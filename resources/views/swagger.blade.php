<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Swagger UI - API Dokumentasi Sistem HR (Araya Business Hub)</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.18.2/swagger-ui.css">
    <style>
        body { margin: 0; background: #fafafa; }
        .topbar { background-color: #1F3F7A !important; padding: 12px 24px !important; }
        .topbar-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #ffffff;
            font-family: sans-serif;
        }
        .topbar-wrapper a.back-btn {
            color: #ffffff;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.15);
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
        }
        .topbar-wrapper a.back-btn:hover { background: rgba(255, 255, 255, 0.25); }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="topbar-wrapper">
            <div>
                <strong>Araya Business Hub — Dokumentasi REST API & RBAC Lintas 4 Modul (M12, M13, M14)</strong>
            </div>
            <a href="{{ url('/') }}" class="back-btn">&larr; Kembali ke Dashboard</a>
        </div>
    </div>

    <div id="swagger-ui"></div>

    <script src="https://unpkg.com/swagger-ui-dist@5.18.2/swagger-ui-bundle.js"></script>
    <script>
        const spec = {
            openapi: "3.0.3",
            info: {
                title: "API Sistem HR - Modul M12 (Login, RBAC HR vs Employee, & Kontrak Data)",
                version: "2.1.0",
                description: "Dokumentasi RESTful API terpadu yang menyelaraskan `/api/employees` dan `/api/karyawan` dengan kontrol akses berbasis role (**RBAC Lintas 4 Modul**):\n\n" +
                    "### Daftar Akun Seeder Terbaru (Database Neon — ID 1 s/d 8, Password: `password123`):\n" +
                    "| ID (`user.id` = `employee_id`) | NIK | Nama | Email | Role | Jabatan | Divisi | Status |\n" +
                    "| :---: | :--- | :--- | :--- | :--- | :--- | :--- | :--- |\n" +
                    "| **1** | `EMP-1001` | Rani Kusumawati | `hr@araya.com` | **Admin HR** | HR Manager | SDM | `aktif` |\n" +
                    "| **2** | `EMP-1002` | Andi Pratama | `andi@araya.com` | **Employee** | Software Engineer | Teknologi Informasi | `aktif` |\n" +
                    "| **3** | `EMP-1003` | Sinta Maharani | `sinta@araya.com` | **Employee** | Staff Keuangan | Keuangan | `aktif` |\n" +
                    "| **4** | `EMP-1004` | Budi Santoso | `budi@araya.com` | **Employee** | Analis Data | Teknologi Informasi | `aktif` |\n" +
                    "| **5** | `EMP-1005` | Lestari Wulandari | `lestari@araya.com` | **Employee** | Spesialis Rekrutmen | SDM | `aktif` |\n" +
                    "| **6** | `EMP-1006` | Dewi Anggraini | `dewi@araya.com` | **Employee** | Staff Operasional | Operasional | `aktif` |\n" +
                    "| **7** | `EMP-1007` | Rizky Pratama | `rizky@araya.com` | **Employee** | Admin Gudang | Logistik | `aktif` |\n" +
                    "| **8** | `EMP-1008` | Ahmad Fauzi | `ahmad@araya.com` | **Employee** | Spesialis Logistik | Logistik | `nonaktif` |\n\n" +
                    "### Cara Autentikasi di Swagger / Modul Lain:\n" +
                    "1. Jalankan **`POST /api/login`**, salin nilai `token`, lalu klik tombol hijau **`Authorize`** di kanan atas dan masukkan token tersebut, **ATAU**\n" +
                    "2. Gunakan Header **`X-User-Role`** (`Admin HR` atau `Employee`) dan **`X-Employee-Id`**."
            },
            servers: [
                { url: window.location.origin, description: "Server Aktif Saat Ini" },
                { url: "https://kelompok4-m12-sistem-hr-manajemen-d.vercel.app", description: "Production Server (Vercel + Neon PostgreSQL)" },
                { url: "http://127.0.0.1:8000", description: "Local Development Server" }
            ],
            security: [
                { BearerAuth: [] }
            ],
            tags: [
                { name: "1. Autentikasi & Perjanjian User (4 Modul)", description: "Endpoint Login, Cek Profil/Role, dan Logout" },
                { name: "2. Karyawan Aktif (Hanya HR)", description: "Endpoint kontrak data karyawan aktif (Diselaraskan: /api/employees/active, /api/employees/aktif, /api/karyawan/aktif)" },
                { name: "3. Data Karyawan / Employees (Identik)", description: "HR dapat mengambil seluruh data karyawan; User biasa hanya dapat mengambil datanya sendiri" },
                { name: "4. Deaktivasi Karyawan (Hanya HR)", description: "Menonaktifkan karyawan dan mencatat tanggal berhenti tanpa hard delete" },
                { name: "5. Jatah Cuti Tahunan (M12-US3)", description: "Pengaturan jatah cuti tahunan per karyawan (standar 12 hari/tahun), sinkronisasi sisa cuti, dan validasi bilangan bulat positif" },
                { name: "6. Pengajuan Cuti Karyawan (M12-US4)", description: "Pengajuan cuti karyawan (status awal 'pending') dengan validasi kecukupan sisa_cuti dan rentang tanggal tidak bertabrakan" },
                { name: "7. Persetujuan Cuti & Kontrak M13 (M12-US5)", description: "Persetujuan/penolakan cuti oleh Admin HR (otomatis potong sisa_cuti / catat alasan_penolakan) serta kontrak /api/leaves/approved ke Modul M13" }
            ],
            paths: {
                "/api/login": {
                    post: {
                        tags: ["1. Autentikasi & Perjanjian User (4 Modul)"],
                        security: [],
                        summary: "Login pengguna (HR / Employee) menggunakan Email atau NIK",
                        requestBody: {
                            required: true,
                            content: {
                                "application/json": {
                                    schema: {
                                        type: "object",
                                        properties: {
                                            email: { type: "string", example: "hr@araya.com" },
                                            password: { type: "string", example: "password123" }
                                        }
                                    }
                                }
                            }
                        },
                        responses: {
                            "200": { description: "Login berhasil dan mengembalikan Bearer token beserta role & employee_id" },
                            "401": { description: "Email/NIK atau password salah" }
                        }
                    }
                },
                "/api/me": {
                    get: {
                        tags: ["1. Autentikasi & Perjanjian User (4 Modul)"],
                        summary: "Melihat profil user, role, dan data karyawan yang sedang login",
                        responses: {
                            "200": { description: "Profil pengguna berhasil diambil" },
                            "401": { description: "Unauthenticated" }
                        }
                    }
                },
                "/api/employees/active": {
                    get: {
                        tags: ["2. Karyawan Aktif (Hanya HR)"],
                        summary: "Mengambil daftar seluruh karyawan aktif — HANYA HR",
                        description: "Alias identik yang juga tersedia:\n- `GET /api/employees/aktif`\n- `GET /api/karyawan/aktif`\n- `GET /api/karyawan/active`\n- `GET /api/employees?status_kerja=aktif`",
                        responses: {
                            "200": { description: "Berhasil mengambil daftar karyawan aktif (Khusus HR)" },
                            "403": { description: "Akses ditolak jika diakses oleh role Employee biasa" }
                        }
                    }
                },
                "/api/karyawan/aktif": {
                    get: {
                        tags: ["2. Karyawan Aktif (Hanya HR)"],
                        summary: "Mengambil daftar seluruh karyawan aktif (Alias Kontrak M13 & M14) — HANYA HR",
                        responses: {
                            "200": { description: "Berhasil mengambil daftar karyawan aktif (Khusus HR)" },
                            "403": { description: "Akses ditolak jika diakses oleh role Employee biasa" }
                        }
                    }
                },
                "/api/employees": {
                    get: {
                        tags: ["3. Data Karyawan / Employees (Identik)"],
                        summary: "Mengambil daftar karyawan (HR: seluruh karyawan | Employee: hanya data diri sendiri)",
                        description: "Identik dengan `GET /api/karyawan`.",
                        parameters: [
                            {
                                name: "status_kerja",
                                in: "query",
                                required: false,
                                description: "Filter status (`aktif` / `active` atau `nonaktif` — hanya untuk HR)",
                                schema: { type: "string", enum: ["aktif", "nonaktif"] }
                            }
                        ],
                        responses: {
                            "200": { description: "Berhasil mengambil data karyawan sesuai hak akses role" },
                            "401": { description: "Belum login" },
                            "403": { description: "User biasa mencoba memfilter seluruh karyawan aktif" }
                        }
                    },
                    post: {
                        tags: ["3. Data Karyawan / Employees (Identik)"],
                        summary: "Menambahkan karyawan baru — HANYA HR",
                        description: "Identik dengan `POST /api/karyawan`. Mendukung field Indonesia (`nama`, `jabatan`, `divisi`) maupun Inggris (`name`, `position`, `department`).",
                        requestBody: {
                            required: true,
                            content: {
                                "application/json": {
                                    schema: { $ref: "#/components/schemas/EmployeeInput" }
                                }
                            }
                        },
                        responses: {
                            "201": { description: "Karyawan berhasil disimpan" },
                            "403": { description: "Akses ditolak (Bukan HR)" },
                            "422": { description: "Validasi gagal / NIK duplikat" }
                        }
                    }
                },
                "/api/employees/{id}": {
                    get: {
                        tags: ["3. Data Karyawan / Employees (Identik)"],
                        summary: "Detail 1 karyawan (HR: bebas | Employee: hanya ID miliknya sendiri)",
                        description: "Identik dengan `GET /api/karyawan/{id}`.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        responses: {
                            "200": { description: "Detail karyawan berhasil diambil" },
                            "403": { description: "User biasa mencoba melihat data karyawan lain" },
                            "404": { description: "Data karyawan tidak ditemukan" }
                        }
                    },
                    put: {
                        tags: ["3. Data Karyawan / Employees (Identik)"],
                        summary: "Memperbarui data karyawan — HANYA HR",
                        description: "Identik dengan `PUT /api/karyawan/{id}`.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        requestBody: {
                            required: true,
                            content: {
                                "application/json": {
                                    schema: { $ref: "#/components/schemas/EmployeeInput" }
                                }
                            }
                        },
                        responses: {
                            "200": { description: "Data karyawan berhasil diperbarui" },
                            "403": { description: "Akses ditolak (Bukan HR)" }
                        }
                    }
                },
                "/api/employees/{id}/deactivate": {
                    patch: {
                        tags: ["4. Deaktivasi Karyawan (Hanya HR)"],
                        summary: "Menonaktifkan karyawan & mencatat tanggal berhenti — HANYA HR",
                        description: "Identik dengan `PATCH /api/karyawan/{id}/deactivate`.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 2 } }
                        ],
                        requestBody: {
                            required: true,
                            content: {
                                "application/json": {
                                    schema: {
                                        type: "object",
                                        required: ["tanggal_berhenti"],
                                        properties: {
                                            tanggal_berhenti: { type: "string", format: "date", example: "2026-10-26" }
                                        }
                                    }
                                }
                            }
                        },
                        responses: {
                            "200": { description: "Karyawan berhasil dinonaktifkan" },
                            "403": { description: "Akses ditolak: Hanya HR yang boleh menonaktifkan karyawan" }
                        }
                    }
                },
                "/api/employees/{id}/activate": {
                    patch: {
                        tags: ["4. Deaktivasi Karyawan (Hanya HR)"],
                        summary: "Mengaktifkan kembali karyawan yang nonaktif & mencatat tanggal aktif baru ke riwayat — HANYA HR",
                        description: "Identik dengan `PATCH /api/karyawan/{id}/activate`. Setiap kali karyawan diaktifkan kembali setelah dinonaktifkan, tanggal aktif baru tercatat di tabel `employee_status_histories` tanpa menghapus riwayat tanggal berhenti sebelumnya.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 8 } }
                        ],
                        requestBody: {
                            required: false,
                            content: {
                                "application/json": {
                                    schema: {
                                        type: "object",
                                        properties: {
                                            tanggal_aktif: { type: "string", format: "date", example: "2026-11-10" },
                                            keterangan: { type: "string", example: "Karyawan diaktifkan kembali setelah perpanjangan kontrak." }
                                        }
                                    }
                                }
                            }
                        },
                        responses: {
                            "200": { description: "Karyawan berhasil diaktifkan kembali dan tercatat di riwayat" },
                            "403": { description: "Akses ditolak: Hanya HR yang boleh mengaktifkan karyawan" }
                        }
                    }
                },
                "/api/employees/{id}/status-histories": {
                    get: {
                        tags: ["4. Deaktivasi Karyawan (Hanya HR)"],
                        summary: "Melihat riwayat tanggal status aktif & nonaktif karyawan",
                        description: "Identik dengan `GET /api/karyawan/{id}/status-histories`.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 7 } }
                        ],
                        responses: {
                            "200": { description: "Riwayat status aktif/nonaktif karyawan berhasil diambil" }
                        }
                    }
                },
                "/api/leave-quotas": {
                    get: {
                        tags: ["5. Jatah Cuti Tahunan (M12-US3)"],
                        summary: "Melihat daftar jatah cuti tahunan (HR: semua | Employee: milik sendiri)",
                        description: "Identik dengan `GET /api/jatah-cuti`. Mendukung filter `?tahun=2026` dan `?employee_id=1`.",
                        parameters: [
                            { name: "tahun", in: "query", required: false, schema: { type: "integer", example: 2026 } },
                            { name: "employee_id", in: "query", required: false, schema: { type: "integer", example: 2 } }
                        ],
                        responses: {
                            "200": { description: "Daftar jatah cuti tahunan berhasil diambil" },
                            "401": { description: "Unauthenticated" },
                            "403": { description: "Employee mencoba melihat kuota karyawan lain" }
                        }
                    },
                    post: {
                        tags: ["5. Jatah Cuti Tahunan (M12-US3)"],
                        summary: "Menetapkan jatah cuti tahunan karyawan (standar 12 hari/tahun) — HANYA HR",
                        description: "Identik dengan `POST /api/jatah-cuti`. Jika `jatah_cuti` tidak diisi, otomatis memakai standar 12 hari/tahun dan menyinkronkan `sisa_cuti` sama dengan `jatah_cuti`. Memvalidasi bilangan bulat positif (> 0).",
                        requestBody: {
                            required: true,
                            content: {
                                "application/json": {
                                    schema: { $ref: "#/components/schemas/LeaveQuotaInput" }
                                }
                            }
                        },
                        responses: {
                            "201": { description: "Jatah cuti tahunan berhasil ditetapkan dan sisa cuti tersinkronisasi" },
                            "403": { description: "Akses ditolak (Bukan HR)" },
                            "422": { description: "Validasi gagal (bukan bilangan bulat positif, karyawan nonaktif, atau kuota tahun tersebut sudah ada)" }
                        }
                    }
                },
                "/api/leave-quotas/initialize": {
                    post: {
                        tags: ["5. Jatah Cuti Tahunan (M12-US3)"],
                        summary: "Inisialisasi massal jatah cuti standar (12 hari/tahun) untuk seluruh karyawan aktif — HANYA HR",
                        description: "Identik dengan `POST /api/jatah-cuti/inisialisasi`. Membuat catatan kuota cuti tahunan bagi seluruh karyawan berstatus `aktif` yang belum memiliki kuota di tahun terpilih.",
                        requestBody: {
                            required: false,
                            content: {
                                "application/json": {
                                    schema: {
                                        type: "object",
                                        properties: {
                                            tahun: { type: "integer", example: 2026 },
                                            jatah_cuti: { type: "integer", minimum: 1, example: 12, description: "Default 12 hari/tahun (bilangan bulat positif)" }
                                        }
                                    }
                                }
                            }
                        },
                        responses: {
                            "201": { description: "Inisialisasi jatah cuti massal berhasil" },
                            "403": { description: "Akses ditolak (Bukan HR)" },
                            "422": { description: "Validasi gagal (jatah_cuti atau tahun tidak valid)" }
                        }
                    }
                },
                "/api/leave-quotas/{id}": {
                    get: {
                        tags: ["5. Jatah Cuti Tahunan (M12-US3)"],
                        summary: "Detail jatah cuti tahunan berdasarkan ID (HR: bebas | Employee: milik sendiri)",
                        description: "Identik dengan `GET /api/jatah-cuti/{id}`.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        responses: {
                            "200": { description: "Detail jatah cuti berhasil diambil" },
                            "403": { description: "Akses ditolak" },
                            "404": { description: "Data jatah cuti tidak ditemukan" }
                        }
                    },
                    put: {
                        tags: ["5. Jatah Cuti Tahunan (M12-US3)"],
                        summary: "Memperbarui jatah cuti & menyinkronkan sisa cuti otomatis — HANYA HR",
                        description: "Identik dengan `PUT /api/jatah-cuti/{id}`. Otomatis menghitung ulang `sisa_cuti = jatah_cuti_baru - cuti_terpakai` dan menolak nilai bukan bilangan bulat positif atau lebih kecil dari cuti yang sudah terpakai.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        requestBody: {
                            required: true,
                            content: {
                                "application/json": {
                                    schema: {
                                        type: "object",
                                        required: ["jatah_cuti"],
                                        properties: {
                                            jatah_cuti: { type: "integer", minimum: 1, example: 15, description: "Bilangan bulat positif (>= 1)" },
                                            tahun: { type: "integer", example: 2026 }
                                        }
                                    }
                                }
                            }
                        },
                        responses: {
                            "200": { description: "Jatah cuti diperbarui dan sisa cuti tersinkronisasi" },
                            "403": { description: "Akses ditolak (Bukan HR)" },
                            "404": { description: "Data jatah cuti tidak ditemukan" },
                            "422": { description: "Validasi gagal (bukan bilangan bulat positif atau lebih kecil dari cuti terpakai)" }
                        }
                    },
                    delete: {
                        tags: ["5. Jatah Cuti Tahunan (M12-US3)"],
                        summary: "Menghapus data jatah cuti (jika belum terpakai) — HANYA HR",
                        description: "Identik dengan `DELETE /api/jatah-cuti/{id}`.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        responses: {
                            "200": { description: "Data jatah cuti berhasil dihapus" },
                            "403": { description: "Akses ditolak (Bukan HR)" },
                            "422": { description: "Tidak dapat dihapus karena cuti sudah terpakai" }
                        }
                    }
                },
                "/api/employees/{employeeId}/leave-quotas": {
                    get: {
                        tags: ["5. Jatah Cuti Tahunan (M12-US3)"],
                        summary: "Melihat jatah cuti tahunan berdasarkan ID Karyawan",
                        description: "Identik dengan `GET /api/karyawan/{employeeId}/jatah-cuti`.",
                        parameters: [
                            { name: "employeeId", in: "path", required: true, schema: { type: "integer", example: 2 } },
                            { name: "tahun", in: "query", required: false, schema: { type: "integer", example: 2026 } }
                        ],
                        responses: {
                            "200": { description: "Data jatah cuti karyawan berhasil diambil" },
                            "403": { description: "Employee mencoba melihat jatah cuti karyawan lain" },
                            "404": { description: "Data karyawan tidak ditemukan" }
                        }
                    }
                },
                "/api/leave-requests": {
                    get: {
                        tags: ["6. Pengajuan Cuti Karyawan (M12-US4)"],
                        summary: "Melihat daftar pengajuan cuti (HR: semua | Employee: milik sendiri)",
                        description: "Identik dengan `GET /api/pengajuan-cuti`. Mendukung filter `?status=pending|disetujui|ditolak`, `?tahun=2026`, dan `?employee_id=2`.",
                        parameters: [
                            { name: "status", in: "query", required: false, schema: { type: "string", enum: ["pending", "disetujui", "ditolak"] } },
                            { name: "tahun", in: "query", required: false, schema: { type: "integer", example: 2026 } },
                            { name: "employee_id", in: "query", required: false, schema: { type: "integer", example: 2 } }
                        ],
                        responses: {
                            "200": { description: "Daftar pengajuan cuti berhasil diambil" },
                            "401": { description: "Unauthenticated" },
                            "403": { description: "Employee mencoba melihat pengajuan cuti karyawan lain" }
                        }
                    },
                    post: {
                        tags: ["6. Pengajuan Cuti Karyawan (M12-US4)"],
                        summary: "Mengajukan cuti baru (status awal: pending) — validasi sisa_cuti & anti-tabrakan tanggal",
                        description: "Identik dengan `POST /api/pengajuan-cuti`. `jumlah_hari` dihitung otomatis inklusif dari `tanggal_mulai` s/d `tanggal_selesai`. Memvalidasi kecukupan `sisa_cuti` (memperhitungkan pengajuan `pending` lain) serta memastikan rentang tanggal tidak bertabrakan dengan pengajuan `pending` atau `disetujui`.",
                        requestBody: {
                            required: true,
                            content: {
                                "application/json": {
                                    schema: { $ref: "#/components/schemas/LeaveRequestInput" }
                                }
                            }
                        },
                        responses: {
                            "201": { description: "Pengajuan cuti berhasil dikirim dengan status pending" },
                            "401": { description: "Unauthenticated" },
                            "403": { description: "Employee mencoba mengajukan cuti atas nama karyawan lain" },
                            "422": { description: "Validasi gagal (sisa cuti tidak cukup, tanggal bertabrakan, kuota belum diatur, atau format tanggal tidak valid)" }
                        }
                    }
                },
                "/api/leave-requests/{id}": {
                    get: {
                        tags: ["6. Pengajuan Cuti Karyawan (M12-US4)"],
                        summary: "Detail 1 pengajuan cuti (HR: bebas | Employee: milik sendiri)",
                        description: "Identik dengan `GET /api/pengajuan-cuti/{id}`.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        responses: {
                            "200": { description: "Detail pengajuan cuti berhasil diambil" },
                            "403": { description: "Akses ditolak" },
                            "404": { description: "Data pengajuan cuti tidak ditemukan" }
                        }
                    },
                    delete: {
                        tags: ["6. Pengajuan Cuti Karyawan (M12-US4)"],
                        summary: "Membatalkan pengajuan cuti yang masih berstatus pending",
                        description: "Identik dengan `DELETE /api/pengajuan-cuti/{id}`. Hanya dapat dibatalkan oleh pemilik pengajuan atau Admin HR selama status masih `pending`.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        responses: {
                            "200": { description: "Pengajuan cuti berhasil dibatalkan" },
                            "403": { description: "Akses ditolak" },
                            "422": { description: "Pengajuan cuti yang sudah diproses tidak dapat dibatalkan" }
                        }
                    }
                },
                "/api/employees/{employeeId}/leave-requests": {
                    get: {
                        tags: ["6. Pengajuan Cuti Karyawan (M12-US4)"],
                        summary: "Riwayat pengajuan cuti & ringkasan kuota cuti milik 1 karyawan",
                        description: "Identik dengan `GET /api/karyawan/{employeeId}/pengajuan-cuti`.",
                        parameters: [
                            { name: "employeeId", in: "path", required: true, schema: { type: "integer", example: 2 } },
                            { name: "tahun", in: "query", required: false, schema: { type: "integer", example: 2026 } },
                            { name: "status", in: "query", required: false, schema: { type: "string", enum: ["pending", "disetujui", "ditolak"] } }
                        ],
                        responses: {
                            "200": { description: "Riwayat pengajuan cuti karyawan berhasil diambil" },
                            "403": { description: "Employee mencoba melihat pengajuan cuti karyawan lain" },
                            "404": { description: "Data karyawan tidak ditemukan" }
                        }
                    }
                },
                "/api/leave-requests/{id}/approve": {
                    patch: {
                        tags: ["7. Persetujuan Cuti & Kontrak M13 (M12-US5)"],
                        summary: "Menyetujui pengajuan cuti & otomatis memotong sisa_cuti — HANYA HR",
                        description: "Identik dengan `PATCH /api/pengajuan-cuti/{id}/setujui` dan `PATCH /api/leaves/{id}/approve`. Mengubah status `pending` menjadi `disetujui` dan memotong `sisa_cuti` pada `leave_quotas` secara atomik.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        responses: {
                            "200": { description: "Pengajuan cuti disetujui dan sisa_cuti berhasil dipotong" },
                            "401": { description: "Unauthenticated" },
                            "403": { description: "Akses ditolak: Hanya Admin HR yang dapat menyetujui cuti" },
                            "404": { description: "Data pengajuan cuti tidak ditemukan" },
                            "422": { description: "Pengajuan sudah diproses sebelumnya atau sisa_cuti tidak mencukupi" }
                        }
                    }
                },
                "/api/leave-requests/{id}/reject": {
                    patch: {
                        tags: ["7. Persetujuan Cuti & Kontrak M13 (M12-US5)"],
                        summary: "Menolak pengajuan cuti & wajib mencatat alasan_penolakan — HANYA HR",
                        description: "Identik dengan `PATCH /api/pengajuan-cuti/{id}/tolak` dan `PATCH /api/leaves/{id}/reject`. Mengubah status `pending` menjadi `ditolak` tanpa mengurangi `sisa_cuti` karyawan.",
                        parameters: [
                            { name: "id", in: "path", required: true, schema: { type: "integer", example: 1 } }
                        ],
                        requestBody: {
                            required: true,
                            content: {
                                "application/json": {
                                    schema: {
                                        type: "object",
                                        required: ["alasan_penolakan"],
                                        properties: {
                                            alasan_penolakan: { type: "string", example: "Jadwal rilis proyek sedang padat, silakan ajukan pada minggu berikutnya." }
                                        }
                                    }
                                }
                            }
                        },
                        responses: {
                            "200": { description: "Pengajuan cuti ditolak dengan alasan penolakan tercatat" },
                            "401": { description: "Unauthenticated" },
                            "403": { description: "Akses ditolak: Hanya Admin HR yang dapat menolak cuti" },
                            "404": { description: "Data pengajuan cuti tidak ditemukan" },
                            "422": { description: "Alasan penolakan kosong atau pengajuan sudah diproses sebelumnya" }
                        }
                    }
                },
                "/api/leaves/approved": {
                    get: {
                        tags: ["7. Persetujuan Cuti & Kontrak M13 (M12-US5)"],
                        summary: "Kontrak Antarmodul M12 -> M13: Daftar cuti berstatus disetujui — HANYA HR",
                        description: "Alias: `GET /api/leave-requests/approved`, `GET /api/pengajuan-cuti/disetujui`. Mengembalikan field kontrak: `employee_id`, `nik`, `nama`, `tanggal_mulai`, `tanggal_selesai`, `jumlah_hari`, `status` (`disetujui`).",
                        parameters: [
                            { name: "tanggal", in: "query", required: false, description: "Filter karyawan yang sedang cuti pada tanggal tertentu (YYYY-MM-DD)", schema: { type: "string", format: "date", example: "2026-06-11" } },
                            { name: "tanggal_mulai", in: "query", required: false, schema: { type: "string", format: "date" } },
                            { name: "tanggal_selesai", in: "query", required: false, schema: { type: "string", format: "date" } },
                            { name: "tahun", in: "query", required: false, schema: { type: "integer", example: 2026 } },
                            { name: "employee_id", in: "query", required: false, schema: { type: "integer", example: 2 } }
                        ],
                        responses: {
                            "200": { description: "Daftar pengajuan cuti disetujui berhasil diambil" },
                            "401": { description: "Unauthenticated" },
                            "403": { description: "Akses ditolak (Bukan HR)" }
                        }
                    }
                }
            },
            components: {
                securitySchemes: {
                    BearerAuth: {
                        type: "http",
                        scheme: "bearer",
                        description: "Masukkan token dari hasil POST /api/login"
                    }
                },
                schemas: {
                    EmployeeInput: {
                        type: "object",
                        required: ["nik", "nama", "jabatan", "divisi", "status_kerja"],
                        properties: {
                            nik: { type: "string", example: "EMP-1009", description: "Hanya huruf, angka, dan tanda hubung (-). Menolak simbol/karakter aneh." },
                            nama: { type: "string", example: "Siti Aminah", description: "Hanya huruf, spasi, titik, koma, dan petik. Menolak angka & karakter aneh." },
                            jabatan: { type: "string", example: "Spesialis SDM" },
                            divisi: { type: "string", example: "SDM" },
                            status_kerja: { type: "string", enum: ["aktif", "nonaktif"], example: "aktif" },
                            tanggal_aktif: { type: "string", format: "date", example: "2026-11-09" },
                            nik_ktp: { type: "string", example: "3273015505990009", description: "16 digit angka sesuai KTP" },
                            tempat_lahir: { type: "string", example: "Bandung" },
                            tanggal_lahir: { type: "string", format: "date", example: "1999-05-15" },
                            jenis_kelamin: { type: "string", enum: ["Laki-laki", "Perempuan"], example: "Perempuan" },
                            golongan_darah: { type: "string", enum: ["A", "B", "AB", "O", "-"], example: "O" },
                            alamat: { type: "string", example: "Jl. Ir. H. Juanda No. 120" },
                            rt_rw: { type: "string", example: "003/005" },
                            kelurahan_desa: { type: "string", example: "Lebakgede" },
                            kecamatan: { type: "string", example: "Coblong" },
                            kabupaten_kota: { type: "string", example: "Kota Bandung" },
                            provinsi: { type: "string", example: "Jawa Barat" },
                            agama: { type: "string", example: "Islam" },
                            status_perkawinan: { type: "string", example: "Belum Kawin" },
                            pekerjaan_ktp: { type: "string", example: "Karyawan Swasta" },
                            kewarganegaraan: { type: "string", enum: ["WNI", "WNA"], example: "WNI" }
                        }
                    },
                    LeaveQuotaInput: {
                        type: "object",
                        required: ["employee_id"],
                        properties: {
                            employee_id: { type: "integer", example: 2, description: "ID karyawan aktif" },
                            tahun: { type: "integer", minimum: 2000, maximum: 2100, example: 2026, description: "Tahun periode cuti (default tahun berjalan)" },
                            jatah_cuti: { type: "integer", minimum: 1, maximum: 365, example: 12, description: "Kuota cuti tahunan dalam hari. Wajib bilangan bulat positif (default standar 12 hari/tahun)" }
                        }
                    },
                    LeaveRequestInput: {
                        type: "object",
                        required: ["tanggal_mulai", "tanggal_selesai", "alasan_cuti"],
                        properties: {
                            employee_id: { type: "integer", example: 2, description: "Opsional untuk Employee (otomatis dari akun login). Admin HR dapat menentukan ID karyawan." },
                            tanggal_mulai: { type: "string", format: "date", example: "2026-06-10", description: "Tanggal mulai cuti (YYYY-MM-DD)" },
                            tanggal_selesai: { type: "string", format: "date", example: "2026-06-12", description: "Tanggal selesai cuti (YYYY-MM-DD, harus >= tanggal_mulai dalam tahun yang sama)" },
                            alasan_cuti: { type: "string", example: "Keperluan acara keluarga di luar kota.", description: "Alasan pengajuan cuti (minimal 3 karakter)" }
                        }
                    }
                }
            }
        };

        window.onload = function() {
            SwaggerUIBundle({
                spec: spec,
                dom_id: '#swagger-ui',
                deepLinking: true,
                presets: [SwaggerUIBundle.presets.apis],
                layout: "BaseLayout"
            });
        };
    </script>
</body>
</html>
