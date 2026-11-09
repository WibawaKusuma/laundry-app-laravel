import { ref } from 'vue';

const bluetoothDevice = ref(null);
const printCharacteristic = ref(null);
const isConnected = ref(false);
const printerName = ref('');
const isPrinting = ref(false);

export function useBluetoothPrinter() {
  const isSupported = typeof navigator !== 'undefined' && 'bluetooth' in navigator;

  const connect = async () => {
    if (!isSupported) {
      throw new Error('Browser ini tidak mendukung Web Bluetooth. Gunakan Google Chrome atau Microsoft Edge.');
    }

    try {
      // Standard thermal printer GATT service UUIDs
      const device = await navigator.bluetooth.requestDevice({
        acceptAllDevices: true,
        optionalServices: [
          '000018f0-0000-1000-8000-00805f9b34fb',
          'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
          0xff00,
          0x18f0,
        ],
      });

      device.addEventListener('gattserverdisconnected', onDisconnected);

      const server = await device.gatt.connect();
      const services = await server.getPrimaryServices();

      let targetCharacteristic = null;
      for (const service of services) {
        const characteristics = await service.getCharacteristics();
        for (const char of characteristics) {
          if (char.properties.write || char.properties.writeWithoutResponse) {
            targetCharacteristic = char;
            break;
          }
        }
        if (targetCharacteristic) break;
      }

      if (!targetCharacteristic) {
        throw new Error('Tidak ditemukan karakteristik write pada printer Bluetooth ini.');
      }

      bluetoothDevice.value = device;
      printCharacteristic.value = targetCharacteristic;
      isConnected.value = true;
      printerName.value = device.name || 'Thermal Printer';

      return { success: true, deviceName: printerName.value };
    } catch (err) {
      isConnected.value = false;
      throw err;
    }
  };

  const onDisconnected = () => {
    isConnected.value = false;
    printCharacteristic.value = null;
    bluetoothDevice.value = null;
    printerName.value = '';
  };

  const disconnect = () => {
    if (bluetoothDevice.value?.gatt?.connected) {
      bluetoothDevice.value.gatt.disconnect();
    }
    onDisconnected();
  };

  const printBase64 = async (base64String) => {
    if (!base64String) {
      window.print();
      return;
    }

    if (!isSupported.value) {
      window.print();
      return;
    }

    if (!isConnected.value || !printCharacteristic.value) {
      const wantConnect = confirm('Hubungkan ke Printer Bluetooth? (Klik Batal jika menggunakan printer thermal USB / Driver Windows)');
      if (wantConnect) {
        await connect();
      } else {
        window.print();
        return;
      }
    }

    isPrinting.value = true;
    try {
      const binaryString = atob(base64String);
      const len = binaryString.length;
      const bytes = new Uint8Array(len);
      for (let i = 0; i < len; i++) {
        bytes[i] = binaryString.charCodeAt(i);
      }

      // Chunk size 100 bytes to prevent buffer overflow on low-memory BLE chips
      const chunkSize = 100;
      for (let offset = 0; offset < bytes.length; offset += chunkSize) {
        const slice = bytes.slice(offset, offset + chunkSize);
        if (printCharacteristic.value.writeValueWithoutResponse) {
          await printCharacteristic.value.writeValueWithoutResponse(slice);
        } else {
          await printCharacteristic.value.writeValue(slice);
        }
        // Small pause between chunks
        await new Promise((r) => setTimeout(r, 20));
      }
    } catch (err) {
      console.error('Bluetooth Print error:', err);
      alert('Gagal mengirim ke printer Bluetooth: ' + err.message + '. Mengalihkan ke cetak browser...');
      window.print();
    } finally {
      isPrinting.value = false;
    }
  };

  return {
    isSupported,
    isConnected,
    printerName,
    isPrinting,
    connect,
    disconnect,
    printBase64,
  };
}