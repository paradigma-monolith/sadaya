export const BOARDING_FORM_TYPES = [
  {
    id: 'dokumen_kesehatan',
    label: 'Supervisi Dokumen Kesehatan Kapal',
    shortLabel: 'Dokumen Kesehatan (PHQC/COP)',
    badgeClass: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800',
  },
  {
    id: 'hygiene_sanitasi',
    label: 'Pengamatan Hygiene Sanitasi Kapal',
    shortLabel: 'Hygiene Sanitasi',
    badgeClass: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800',
  },
  {
    id: 'obat_p3k',
    label: 'Pemeriksaan Obat P3K & Kesehatan ABK',
    shortLabel: 'Obat P3K & ABK',
    badgeClass: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/60 dark:text-rose-300 dark:border-rose-800',
  },
  {
    id: 'kutu_busuk',
    label: 'Survey Visual Kutu Busuk (Bed Bug)',
    shortLabel: 'Survey Kutu Busuk',
    badgeClass: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800',
  },
  {
    id: 'izin_jenazah',
    label: 'Checklist Persyaratan Izin Angkut Jenazah',
    shortLabel: 'Izin Angkut Jenazah',
    badgeClass: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800',
  },
];

export const getFormTypeMeta = (id) =>
  BOARDING_FORM_TYPES.find((t) => t.id === id) || BOARDING_FORM_TYPES[0];

// Form 1: Supervisi Checklist Pemeriksaan Dokumen Kesehatan Kapal (Poin 1 - 13)
export const DOKUMEN_KESEHATAN_ROWS = [
  { no: '1', key: 'mdh', label: 'MDH', subToggle: ['SEHAT', 'TIDAK SEHAT'] },
  { no: '2', key: 'sscec', label: 'SSCEC / SSCC', hasMeta: true, hasExp: true, subToggle: ['BERLAKU', 'TIDAK BERLAKU'] },
  { no: '3', key: 'buku_kesehatan', label: 'BUKU KESEHATAN', hasMeta: true, subToggle: ['BERLAKU', 'TIDAK BERLAKU'] },
  { no: '4', key: 'sertifikat_p3k', label: 'SERTIFIKAT P3K KAPAL', hasMeta: true, hasExp: true, subToggle: ['BERLAKU', 'TIDAK BERLAKU'] },
  { no: '5', key: 'crew_list', label: 'CREW LIST / DAFTAR ABK' },
  { no: '6', key: 'vaccination_list', label: 'VACCINATION LIST' },
  { no: '7', key: 'voyage_memo', label: 'CATATAN PERJALANAN (VOYAGE MEMO)' },
  { no: '8', key: 'data_umum_kapal', label: 'DATA UMUM KAPAL' },
  { no: '9', key: 'last_port_clearance', label: 'LAST PORT CLEARANCE', hasMeta: true, subToggle: ['BERLAKU', 'TIDAK BERLAKU'] },
  { no: '10', key: 'phc_last_port', label: 'PHC LAST PORT', hasMeta: true, subToggle: ['BERLAKU', 'TIDAK BERLAKU'] },
  { no: '11', key: 'fasilitas_medik_hdr', label: 'FASILITAS MEDIK', headerOnly: true },
  { no: '-', key: 'ruang_pemeriksaan', label: '- RUANG PEMERIKSAAN' },
  { no: '-', key: 'tenaga_kesehatan', label: '- TENAGA KESEHATAN' },
  { no: '-', key: 'obat_obatan', label: '- OBAT - OBATAN' },
  { no: '12', key: 'tindakan_penyehatan', label: 'DILAKUKAN TINDAKAN PENYEHATAN', defaultTidak: true },
  { no: '13', key: 'jenis_tindakan_hdr', label: 'JENIS TINDAKAN PENYEHATAN YANG DILAKUKAN', headerOnly: true },
  { no: '-', key: 'hapus_tikus', label: '- HAPUS TIKUS', defaultTidak: true },
  { no: '-', key: 'hapus_serangga', label: '- HAPUS SERANGGA', defaultTidak: true },
  { no: '-', key: 'hapus_kuman', label: '- HAPUS KUMAN', defaultTidak: true },
  { no: '-', key: 'hapus_kontaminasi', label: '- HAPUS KONTAMINASI BAHAN BERBAHAYA', defaultTidak: true },
];

// Form 2: Hasil Pengamatan Langsung Hygiene Sanitasi Kapal
export const HYGIENE_GROUPS = [
  {
    no: '1',
    title: 'Ruangan / Compartment',
    items: [
      { key: 'ruangan_perwira', label: 'a. Kamar perwira / Officers Cabin' },
      { key: 'ruangan_abk', label: 'b. Kamar ABK / Crew Cabin' },
      { key: 'ruangan_penumpang', label: 'c. Kamar Penumpang / Passenger Cabin' },
      { key: 'ruangan_dapur', label: 'd. Dapur / Galley' },
      { key: 'ruangan_bahan_makanan', label: 'e. Tempat Bahan Makanan / Provisions Room' },
      { key: 'ruangan_perawatan', label: 'f. Ruang Perawatan / Hospital Room' },
    ],
  },
  {
    no: '2',
    title: 'Fasilitas Sanitasi / Sanitation Facilities',
    items: [
      { key: 'sanitasi_insektisida', label: 'a. Insektisida / Insecticide' },
      { key: 'sanitasi_sampah', label: 'b. Tempat Sampah / Garbage Collect' },
      { key: 'sanitasi_air_bersih', label: 'c. Air Bersih / Fresh Water' },
      { key: 'sanitasi_rat_guard', label: 'd. Pengamanan Tikus / Rat Guard' },
    ],
  },
  {
    no: '3',
    title: 'Fasilitas Lain - lain / Others Facility',
    items: [
      { key: 'lain_obat', label: 'a. Obat - obatan / Medicines' },
      { key: 'lain_vaksinasi', label: 'b. Vaksinasi / Vaccination' },
    ],
  },
  {
    no: '4',
    title: 'Ditemukan Binatang / Serangga / Animal / Insect',
    items: [
      { key: 'vektor_tikus', label: 'a. Tikus / Rats' },
      { key: 'vektor_kecoa', label: 'b. Kecoa / Cockroach' },
      { key: 'vektor_lalat', label: 'c. Lalat / Fly' },
      { key: 'vektor_nyamuk', label: 'd. Nyamuk / Mosquito' },
    ],
  },
];

// Form 3: Pemeriksaan Obat P3K, Kesehatan ABK & Penumpang Kapal
export const OBAT_P3K_ROWS = [
  { code: 'a', label: 'Anti Infeksi', header: true },
  { code: '1)', key: 'antibiotik', label: 'Antibiotik' },
  { code: '2)', key: 'anti_malaria', label: 'Anti Malaria' },
  { code: '3)', key: 'anti_jamur', label: 'Anti Jamur' },
  { code: '4)', key: 'anti_amuba', label: 'Anti Amuba' },
  { code: 'b', label: 'Analgetik / Antipiretik / Anti Inflamasi', header: true },
  { code: '1)', key: 'antalgin', label: 'Antalgin' },
  { code: '2)', key: 'paracetamol', label: 'Paracetamol' },
  { code: '3)', key: 'mefenamic_acid', label: 'Mefenamic Acid' },
  { code: '4)', key: 'ibuprofen', label: 'Ibuprofen' },
  { code: 'c', label: 'Obat Saluran Nafas', header: true },
  { code: '1)', key: 'anti_asma', label: 'Anti Asma' },
  { code: '2)', key: 'antitusif', label: 'Antitusif / Expectoran' },
  { code: '3)', key: 'dekongestan', label: 'Dekongestan' },
  { code: 'd', label: 'Obat Saluran Cerna', header: true },
  { code: '1)', key: 'antacida', label: 'Antacida' },
  { code: '2)', key: 'antiemetik', label: 'Antiemetik' },
  { code: '3)', key: 'antidiare', label: 'Antidiare' },
  { code: 'e', label: 'Obat Jantung Dan Peredaran Darah', header: true },
  { code: '1)', key: 'antihipertensi', label: 'Antihipertensi' },
  { code: 'f', key: 'obat_lain', label: 'Obat lain-lain (mata, telinga, kulit)' },
  { code: 'g', label: 'Obat Alergi', header: true },
  { code: '1)', key: 'ctm', label: 'Chlorpheniramine Maleat (CTM)' },
  { code: '2)', key: 'dexamethasone', label: 'Dexamethasone' },
  { code: 'h', label: 'Alat / Instrumen & Bahan', header: true },
  { code: '1)', key: 'emergency_kit', label: 'Emergency kit' },
  { code: '2)', key: 'bahan_medis', label: 'Bahan (Desinfektan, Kasa Pembalut, Kasa Steril, dll)' },
  { code: 'i', key: 'apd', label: 'APD (Masker, Sarung Tangan, Kacamata, dll)' },
];

// Form 4: Survey Visual Kutu Busuk (23 Items)
export const KUTU_BUSUK_ITEMS = [
  { no: 1, label: 'Kasur matras (mattresses)' },
  { no: 2, label: 'Kasur pegas (box springs)' },
  { no: 3, label: 'Kasur lantai (floor mattress)' },
  { no: 4, label: 'Kepala papan kasur (headboard)' },
  { no: 5, label: 'Rangka papan kasur (bed frames)' },
  { no: 6, label: 'Sofa lapis kain (upholstered furniture)' },
  { no: 7, label: 'Kursi Malas (recliners)' },
  { no: 8, label: 'Lis Dinding Bagian Bawah (baseboards)' },
  { no: 9, label: 'Dibalik Hiasan Dinding (behind pictures)' },
  { no: 10, label: 'Wallpaper dinding terkelupas (under loose wallpaper)' },
  { no: 11, label: 'Stop Kontak (electrical outlets)' },
  { no: 12, label: 'Tumpukan Dokumen / Buku (Stacks of books)' },
  { no: 13, label: 'Tas yang disimpan lama (back packs)' },
  { no: 14, label: 'Koper yang disimpan lama (luggage)' },
  { no: 15, label: 'Gordeng (curtains)' },
  { no: 16, label: 'Boneka (stuffed animals)' },
  { no: 17, label: 'Kaki Meja (furniture legs)' },
  { no: 18, label: 'Kusen dan engsel Pintu (door frames & hinges)' },
  { no: 19, label: 'Box Listrik (wall / ceiling junction)' },
  { no: 20, label: 'Meja Laci Kayu (bed side tables)' },
  { no: 21, label: 'Karpet (edge of carpeting)' },
  { no: 22, label: 'Sela-Sela Sepatu (between shoes)' },
  { no: 23, label: 'Lainnya (others)' },
];

export const KUTU_BUSUK_LOKASI_OPTIONS = [
  'Gudang Bahan Makanan',
  'Dapur',
  'Gudang',
  'Ruang Tidur ABK',
  'Ruang Tidur Perwira',
  'Ruang Tidur Penumpang',
  'Geladak',
  'Ruang Berkumpul',
  'Lis Dinding Kapal',
];

// Form 5: Checklist Persyaratan Izin Angkut Jenazah / Abu Jenazah / Kerangka Jenazah
export const JENAZAH_MUATAN_OPTIONS = [
  { value: 'jenazah', label: 'Jenazah' },
  { value: 'abu_jenazah', label: 'Abu Jenazah' },
  { value: 'kerangka_jenazah', label: 'Kerangka Jenazah' },
];

export const JENAZAH_DOCUMENT_ITEMS = [
  { key: 'surat_kematian_rs', label: 'Surat Keterangan Penyebab Kematian Dari RS', defaultAda: true },
  { key: 'surat_formalin', label: 'Surat Keterangan Pengawetan Jenazah Dengan Formalin', defaultAda: true },
  { key: 'surat_krematorium', label: 'Surat Keterangan Dari Krematorium Untuk Abu Jenazah', defaultAda: false },
  { key: 'surat_pemindahan_kerangka', label: 'Surat Keterangan Pemindahan Untuk Kerangka Jenazah', defaultAda: false },
  { key: 'surat_kepolisian', label: 'Surat Keterangan Kepolisian', defaultAda: false },
];

export const createDefaultPayload = (formType, crewTotal = 0) => {
  if (formType === 'dokumen_kesehatan') {
    const dokumen = {};
    DOKUMEN_KESEHATAN_ROWS.filter((r) => !r.headerOnly).forEach((r) => {
      dokumen[r.key] = {
        status: r.defaultTidak ? 'tidak_ada' : 'ada',
        kondisi_berlaku: r.subToggle ? r.subToggle[0] : '',
        tempat_terbit: '',
        tanggal_terbit: '',
        berlaku_sd: '',
        keterangan: '',
      };
    });
    return {
      dokumen,
      rekomendasi_dokumen: 'phqc',
      petugas_pemeriksa: [
        { nama: '', nip: '' },
        { nama: '', nip: '' },
        { nama: '', nip: '' },
      ],
    };
  }

  if (formType === 'hygiene_sanitasi') {
    const pengamatan = {};
    HYGIENE_GROUPS.forEach((g) => {
      g.items.forEach((it) => {
        pengamatan[it.key] = { nilai: 'V', keterangan: '' };
      });
    });
    return {
      pengamatan,
      kesimpulan: 'baik',
      muatan_rows: [{ bongkar: '', muat: '', pemilik: '' }],
    };
  }

  if (formType === 'obat_p3k') {
    const items = {};
    OBAT_P3K_ROWS.filter((r) => !r.header).forEach((r) => {
      items[r.key] = {
        jumlah: 'cukup',
        exp_date: 'ya',
        kondisi: 'baik',
        petunjuk: 'ada',
      };
    });
    return {
      tempat_penyimpanan: 'ada',
      box_obat: {
        ya_no: 'ya',
        protect_from_light: true,
        easy_to_reach: true,
      },
      items,
      kesehatan_abk: {
        jml_abk: crewTotal || 0,
        abk_sehat: crewTotal || 0,
        abk_sakit: 0,
        jml_penumpang: 0,
        penumpang_sehat: 0,
        penumpang_sakit: 0,
        vaccination: 'ada',
      },
      rekomendasi_p3k: 'diterbitkan',
    };
  }

  if (formType === 'izin_jenazah') {
    const kelengkapan_dokumen = {};
    JENAZAH_DOCUMENT_ITEMS.forEach((doc) => {
      kelengkapan_dokumen[doc.key] = {
        status: doc.defaultAda ? 'ada' : 'tidak_ada',
        tanggal_dokumen: '',
      };
    });
    return {
      jenis_muatan: 'jenazah',
      nama: '',
      kebangsaan: 'Indonesia',
      nik: '',
      alamat_terakhir: '',
      tanggal_lahir: '',
      tempat_meninggal: '',
      jenis_kelamin: 'L',
      sebab_kematian: 'bukan_penyakit_menular',
      sebab_kematian_keterangan: '',
      berangkat_dari: '',
      tujuan_ke: '',
      kelengkapan_dokumen,
      pemetian_memenuhi_syarat: 'ya',
      catatan_rekomendasi: '',
    };
  }

  // kutu_busuk
  const items = {};
  KUTU_BUSUK_ITEMS.forEach((it) => {
    items[it.no] = { ditemukan: 'tidak', keterangan: '' };
  });
  return {
    kategori_lokasi: 'kapal',
    lokasi_spesifik: 'Ruang Tidur ABK',
    item_yang_diperiksa: 'Ruang Tidur ABK & Kasur Matras',
    tanda_keberadaan: {
      telur: false,
      darah: false,
      feses: false,
      kulit: false,
      kutu_hidup: false,
      orang_digigit: false,
    },
    items,
    hasil: 'Tidak ditemukan tanda keberadaan maupun kutu busuk hidup.',
    rekomendasi_tindakan: 'Sanitasi ruang tidur kapal dijaga rutin.',
  };
};
