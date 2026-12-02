<script>
window.SentosaThermal = (function () {
    let cachedSerialPort = null;

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    function notify(msg, type = 'success') {
        if (window.sbToast) {
            window.sbToast(msg, type);
        } else {
            alert(msg);
        }
    }

    function base64ToBytes(b64) {
        const bin = atob(b64);
        const len = bin.length;
        const bytes = new Uint8Array(len);
        for (let i = 0; i < len; i++) {
            bytes[i] = bin.charCodeAt(i);
        }
        return bytes;
    }

    async function writeSerial(bytes, baudRate = 9600, interactive = true) {
        if (!('serial' in navigator)) {
            throw new Error('Browser ini belum mendukung WebSerial. Gunakan Chrome/Edge terbaru atau pilih mode Printer Share Windows.');
        }

        let port = cachedSerialPort;
        if (!port) {
            const ports = await navigator.serial.getPorts();
            port = ports.length > 0 ? ports[0] : null;
        }
        if (!port) {
            if (!interactive) {
                throw new Error('NEEDS_PAIRING');
            }
            port = await navigator.serial.requestPort();
        }
        cachedSerialPort = port;

        if (!port.writable) {
            await port.open({ baudRate: Number(baudRate) || 9600 });
        }

        const writer = port.writable.getWriter();
        try {
            const chunkSize = 512;
            for (let offset = 0; offset < bytes.length; offset += chunkSize) {
                await writer.write(bytes.slice(offset, offset + chunkSize));
            }
        } finally {
            writer.releaseLock();
        }
    }

    function findBulkOutEndpoint(device) {
        if (!device.configuration) return null;
        for (const iface of device.configuration.interfaces) {
            for (const alt of iface.alternates) {
                for (const ep of alt.endpoints) {
                    if (ep.direction === 'out' && ep.type === 'bulk') {
                        return { interfaceNumber: iface.interfaceNumber, alternateSetting: alt.alternateSetting, endpointNumber: ep.endpointNumber };
                    }
                }
            }
        }
        return null;
    }

    async function writeUsb(bytes, interactive = true) {
        if (!('usb' in navigator)) {
            throw new Error('Browser ini belum mendukung WebUSB. Gunakan Chrome/Edge terbaru atau pilih mode Printer Share Windows.');
        }

        const devices = await navigator.usb.getDevices();
        let device = devices.length > 0 ? devices[0] : null;
        if (!device) {
            if (!interactive) {
                throw new Error('NEEDS_PAIRING');
            }
            device = await navigator.usb.requestDevice({ filters: [] });
        }

        await device.open();
        try {
            if (!device.configuration) {
                await device.selectConfiguration(1);
            }
            const target = findBulkOutEndpoint(device);
            if (!target) {
                throw new Error('Printer USB terpilih tidak memiliki endpoint cetak (bulk out). Coba gunakan mode WebSerial atau Windows Share.');
            }
            await device.claimInterface(target.interfaceNumber);
            if (target.alternateSetting) {
                await device.selectAlternateInterface(target.interfaceNumber, target.alternateSetting);
            }
            const chunkSize = 512;
            for (let offset = 0; offset < bytes.length; offset += chunkSize) {
                await device.transferOut(target.endpointNumber, bytes.slice(offset, offset + chunkSize));
            }
            await device.releaseInterface(target.interfaceNumber);
        } finally {
            if (device.opened) {
                await device.close();
            }
        }
    }

    async function sendRawBytes(base64Payload, opts = {}) {
        const mode = opts.mode || 'browser_serial';
        const baudRate = opts.baudRate || 9600;
        const interactive = opts.interactive !== false;
        const bytes = base64ToBytes(base64Payload);

        if (mode === 'rawbt_android') {
            window.location.href = 'rawbt:base64,' + encodeURIComponent(base64Payload);
            return;
        }
        if (mode === 'browser_usb') {
            await writeUsb(bytes, interactive);
            return;
        }
        await writeSerial(bytes, baudRate, interactive);
    }

    async function getDeviceStatus(mode) {
        try {
            if (mode === 'windows_share') {
                return { connected: true, label: 'Siap (Windows Share)' };
            }
            if (mode === 'rawbt_android') {
                return { connected: true, label: 'Siap (App RawBT Android)' };
            }
            if (mode === 'browser_usb') {
                if (!('usb' in navigator)) return { connected: false, label: 'Browser tidak support WebUSB' };
                const devs = await navigator.usb.getDevices();
                return devs.length > 0
                    ? { connected: true, label: 'USB Terhubung: ' + (devs[0].productName || 'Printer Thermal') }
                    : { connected: false, label: 'USB Belum Dipasangkan' };
            }
            if (!('serial' in navigator)) return { connected: false, label: 'Browser tidak support WebSerial' };
            const ports = await navigator.serial.getPorts();
            return (cachedSerialPort || ports.length > 0)
                ? { connected: true, label: 'Serial/Bluetooth Terhubung' }
                : { connected: false, label: 'Printer Belum Dipasangkan' };
        } catch (e) {
            return { connected: false, label: 'Cek Koneksi' };
        }
    }

    async function connectPrinter(mode = 'browser_serial', baudRate = 9600) {
        try {
            if (mode === 'windows_share' || mode === 'rawbt_android') {
                notify('Mode ' + (mode === 'windows_share' ? 'Windows Share' : 'RawBT Android') + ' tidak perlu pairing di browser. Langsung klik Test Print.', 'info');
                return true;
            }
            if (mode === 'browser_usb') {
                if (!('usb' in navigator)) {
                    notify('Gunakan Chrome/Edge untuk koneksi WebUSB langsung.', 'error');
                    return false;
                }
                const dev = await navigator.usb.requestDevice({ filters: [] });
                notify('Printer USB terhubung: ' + (dev.productName || 'Printer Thermal'), 'success');
                return true;
            }
            if (!('serial' in navigator)) {
                notify('Gunakan Chrome/Edge di Windows/Android untuk WebSerial.', 'error');
                return false;
            }
            const port = await navigator.serial.requestPort();
            cachedSerialPort = port;
            if (!port.writable) {
                await port.open({ baudRate: Number(baudRate) || 9600 });
            }
            notify('Printer Bluetooth/Serial berhasil dipasangkan dan siap dipakai!', 'success');
            return true;
        } catch (err) {
            if (err && err.name === 'NotFoundError') {
                notify('Pemilihan perangkat printer dibatalkan.', 'warning');
                return false;
            }
            notify('Gagal menghubungkan printer: ' + (err?.message || err), 'error');
            return false;
        }
    }

    async function postJson(url, body = {}) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify(body),
        });
        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Gagal menghubungi server printer.');
        }
        return data;
    }

    async function printReceipt(endpointUrl, silentAuto = false) {
        try {
            const data = await postJson(endpointUrl, {});
            if (data.server_printed) {
                notify(data.message || 'Struk dicetak ke printer thermal.', 'success');
                return { ok: true, preview: data.preview };
            }
            await sendRawBytes(data.raw_base64, {
                mode: data.mode,
                baudRate: data.baud_rate,
                interactive: !silentAuto,
            });
            notify(
                'Struk berhasil dicetak ke printer thermal' + (data.open_drawer ? ' & laci uang dibuka!' : '.'),
                'success'
            );
            return { ok: true, preview: data.preview };
        } catch (err) {
            if (err && err.message === 'NEEDS_PAIRING') {
                if (!silentAuto) {
                    notify('Klik tombol "Hubungkan Printer" sekali saja untuk memasangkan printer thermal Anda.', 'warning');
                }
                return { ok: false, needsPairing: true };
            }
            if (err && err.name === 'NotFoundError') {
                return { ok: false };
            }
            notify(err?.message || 'Gagal mencetak ke printer thermal.', 'error');
            return { ok: false };
        }
    }

    async function openCashDrawer(endpointUrl) {
        try {
            const data = await postJson(endpointUrl, {});
            if (data.server_printed) {
                notify(data.message || 'Laci uang berhasil dibuka.', 'success');
                return true;
            }
            await sendRawBytes(data.raw_base64, {
                mode: data.mode,
                baudRate: data.baud_rate,
                interactive: true,
            });
            notify('Perintah buka laci uang berhasil dikirim ke printer.', 'success');
            return true;
        } catch (err) {
            if (err && err.name === 'NotFoundError') return false;
            notify(err?.message || 'Gagal membuka laci uang.', 'error');
            return false;
        }
    }

    async function testPrint(endpointUrl, openDrawer = true) {
        try {
            const data = await postJson(endpointUrl, { open_drawer: openDrawer });
            if (data.server_printed) {
                notify(data.message || 'Test cetak thermal berhasil!', 'success');
                return data;
            }
            await sendRawBytes(data.raw_base64, {
                mode: data.mode,
                baudRate: data.baud_rate,
                interactive: true,
            });
            notify('Test print & buka laci berhasil dikirim ke printer!', 'success');
            return data;
        } catch (err) {
            if (err && err.name === 'NotFoundError') return null;
            notify(err?.message || 'Gagal melakukan test print.', 'error');
            return null;
        }
    }

    return {
        getDeviceStatus,
        connectPrinter,
        printReceipt,
        openCashDrawer,
        testPrint,
    };
})();
</script>
