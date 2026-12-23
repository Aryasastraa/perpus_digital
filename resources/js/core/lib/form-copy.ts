/**
 * The words the shared form controls say on their own — placeholders, upload
 * hints, validation nudges. Screens read English by default; wrap a subtree in
 * `FormLocaleProvider` to switch its controls to Indonesian.
 */
export type FormLocale = 'en' | 'id';

export type FormCopy = {
    datePlaceholder: string;
    selectPlaceholder: string;
    phoneHelper: string;
    phoneLeadingZero: string;
    fileTooLarge: (size: string) => string;
    fileTooSmall: (minKB: number) => string;
    fileTypeNotSupported: string;
    fileInvalid: string;
    fileExisting: string;
    fileReplaceWarning: string;
    fileView: string;
    fileReady: string;
    fileResizing: string;
    fileDropHere: string;
    fileChangeOr: string;
    fileDragDropOr: string;
    fileBrowse: string;
    fileMax: string;
    fileMin: string;
    fileNone: string;
    cropTitle: string;
    cropCancel: string;
    cropApply: string;
};

export const FORM_COPY: Record<FormLocale, FormCopy> = {
    en: {
        datePlaceholder: 'Pick a date',
        selectPlaceholder: 'Select an option',
        phoneHelper:
            'Start with the country code, e.g. 62 for Indonesia — no leading 0.',
        phoneLeadingZero:
            'Drop the leading 0 and start with a country code, e.g. 628123456789.',
        fileTooLarge: (size) => `File too large. Max size is ${size}.`,
        fileTooSmall: (minKB) =>
            `File too small. It must be at least ${minKB}KB — a smaller scan is unlikely to be readable.`,
        fileTypeNotSupported: 'File type not supported.',
        fileInvalid: 'Invalid file.',
        fileExisting: 'Existing file',
        fileReplaceWarning:
            'A file is already stored here. Saving replaces it with this one.',
        fileView: 'View file',
        fileReady: 'Ready to upload',
        fileResizing: 'Resizing image…',
        fileDropHere: 'Drop your file here',
        fileChangeOr: 'Change or',
        fileDragDropOr: 'Drag & drop or',
        fileBrowse: 'browse file',
        fileMax: 'max',
        fileMin: 'min',
        fileNone: 'No file uploaded',
        cropTitle: 'Crop Image',
        cropCancel: 'Cancel',
        cropApply: 'Apply Crop',
    },
    id: {
        datePlaceholder: 'Pilih tanggal',
        selectPlaceholder: 'Pilih salah satu',
        phoneHelper:
            'Awali dengan kode negara, misalnya 62 untuk Indonesia — tanpa angka 0 di depan.',
        phoneLeadingZero:
            'Hapus angka 0 di depan dan awali dengan kode negara, misalnya 628123456789.',
        fileTooLarge: (size) => `Ukuran file terlalu besar. Maksimal ${size}.`,
        fileTooSmall: (minKB) =>
            `Ukuran file terlalu kecil. Minimal ${minKB}KB — hasil scan yang lebih kecil biasanya tidak terbaca.`,
        fileTypeNotSupported: 'Jenis file tidak didukung.',
        fileInvalid: 'File tidak valid.',
        fileExisting: 'File tersimpan',
        fileReplaceWarning:
            'Sudah ada file tersimpan. Menyimpan akan menimpanya dengan file ini.',
        fileView: 'Lihat file',
        fileReady: 'Siap diunggah',
        fileResizing: 'Mengecilkan gambar…',
        fileDropHere: 'Lepaskan file di sini',
        fileChangeOr: 'Ganti atau',
        fileDragDropOr: 'Seret & lepas atau',
        fileBrowse: 'pilih file',
        fileMax: 'maks.',
        fileMin: 'min.',
        fileNone: 'Belum ada file',
        cropTitle: 'Potong Gambar',
        cropCancel: 'Batal',
        cropApply: 'Terapkan',
    },
};
