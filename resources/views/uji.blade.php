<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Halaman uji · Sekolahan</title>
    <style>
        :root { color-scheme: light dark; --line: light-dark(#d4d4d0, #44443f); --soft: light-dark(#f4f4f1, #262624); --accent: #1d6b52; --bad: light-dark(#a3261c, #ff9a8f); --good: light-dark(#1d6b52, #7fd4b4); }
        * { box-sizing: border-box; }
        body { font: 16px/1.5 system-ui, sans-serif; margin: 0 auto; max-width: 68rem; padding: 1rem; }
        header, nav, form, .row { display: flex; flex-wrap: wrap; gap: .5rem .75rem; align-items: end; }
        header { justify-content: space-between; align-items: center; }
        h1 { font-size: 1.25rem; margin: 0; } h2 { font-size: 1.125rem; margin: 1.75rem 0 .5rem; }
        nav { border-bottom: 1px solid var(--line); padding: .75rem 0; }
        form { background: var(--soft); border-radius: .5rem; padding: .75rem; margin: .5rem 0; }
        label { display: grid; font-size: .875rem; gap: .125rem; }
        input, select, button { font: inherit; padding: .4rem .6rem; border: 1px solid var(--line); border-radius: .375rem; max-width: 100%; }
        button { cursor: pointer; } button:disabled { opacity: .5; cursor: default; }
        button[type=submit], [aria-current=page] { background: var(--accent); border-color: var(--accent); color: #fff; }
        .scroll { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; } th, td { text-align: left; padding: .4rem .6rem; border-bottom: 1px solid var(--line); }
        td .row { gap: .375rem; }
        #message { white-space: pre-line; min-height: 1.5rem; margin: .75rem 0; } .bad { color: var(--bad); } .good { color: var(--good); }
        details { margin-top: 2rem; } pre { background: var(--soft); padding: .75rem; overflow: auto; max-height: 20rem; font-size: .8125rem; }
        [hidden] { display: none; }
    </style>
</head>
<body>
    <header>
        <h1>Halaman uji Sekolahan</h1>
        <div class="row" id="account" hidden><span id="who"></span><button type="button" id="logout">Keluar</button></div>
    </header>
    <nav id="tabs" aria-label="Menu" hidden></nav>
    <p id="message" role="status"></p>
    <main id="main"></main>
    <details>
        <summary>Jawaban API terakhir</summary>
        <pre id="log">Belum ada permintaan.</pre>
    </details>

    <script>
        const $ = (id) => document.getElementById(id);
        const TOKEN = 'uji-token';
        const ROLES = ['admin', 'bendahara', 'guru', 'kepsek', 'ortu'];
        const rupiah = (n) => 'Rp' + Number(n).toLocaleString('id-ID');
        const now = new Date();
        const today = [now.getFullYear(), now.getMonth() + 1, now.getDate()].map((n) => String(n).padStart(2, '0')).join('-');
        let me = null;

        // Semua teks masuk lewat append(), bukan innerHTML, supaya data dari API tidak dijalankan sebagai HTML.
        function el(tag, props = {}, ...children) {
            const node = Object.assign(document.createElement(tag), props);
            node.append(...children.filter((child) => child !== null && child !== undefined));
            return node;
        }

        function say(text, kind = '') {
            $('message').textContent = text;
            $('message').className = kind;
        }

        async function api(method, path, body) {
            const headers = { Accept: 'application/json' };
            const token = sessionStorage.getItem(TOKEN);
            if (token) headers.Authorization = `Bearer ${token}`;
            if (body && !(body instanceof FormData)) {
                headers['Content-Type'] = 'application/json';
                body = JSON.stringify(body);
            }

            const response = await fetch(`/api/${path}`, { method, headers, body });
            const text = await response.text();
            let data = null;
            try { data = text ? JSON.parse(text) : null; } catch { data = { message: 'Jawaban server bukan JSON.' }; }
            const shown = data?.token ? { ...data, token: '(disembunyikan)' } : data;
            $('log').textContent = `${method} /api/${path} → ${response.status}\n${JSON.stringify(shown, null, 2)}`;

            if (response.status === 401 && token) signOut();
            if (!response.ok) {
                const details = Object.entries(data?.errors ?? {}).map(([field, list]) => `${field}: ${list.join(' ')}`);
                const fallback = response.status === 404 ? 'Tidak ditemukan, atau modulnya sedang dimatikan.' : 'Permintaan gagal.';
                throw new Error(`${response.status} · ${details.join('\n') || data?.message || fallback}`);
            }
            return data;
        }

        /** Menjalankan aksi tombol/form: kunci tombol, tampilkan hasil atau kesalahannya. */
        async function run(button, action) {
            if (button) button.disabled = true;
            say('Memproses…');
            try { say((await action()) ?? '', 'good'); } catch (error) { say(error.message, 'bad'); }
            if (button) button.disabled = false;
        }

        const button = (label, action) => {
            const node = el('button', { type: 'button' }, label);
            node.onclick = () => run(node, action);
            return node;
        };

        function form(fields, submitLabel, onSubmit) {
            const submit = el('button', { type: 'submit' }, submitLabel);
            const node = el('form', {}, ...fields.map(({ label, options, ...props }) => {
                const input = options
                    ? el('select', { name: props.name, required: !!props.required }, ...options.map(([value, text]) => el('option', { value }, text)))
                    : el('input', props);
                if (options && props.value !== undefined) input.value = props.value;
                return el('label', {}, label, input);
            }), submit);
            node.onsubmit = (event) => {
                event.preventDefault();
                const values = Object.fromEntries([...new FormData(node)].filter(([, value]) => value !== ''));
                run(submit, () => onSubmit(values, node));
            };
            return node;
        }

        function table(headers, rows) {
            if (!rows.length) return el('p', {}, 'Belum ada data.');
            return el('div', { className: 'scroll' }, el('table', {},
                el('thead', {}, el('tr', {}, ...headers.map((text) => el('th', { scope: 'col' }, text)))),
                el('tbody', {}, ...rows.map((cells) => el('tr', {}, ...cells.map((cell) => el('td', {}, cell ?? '–')))))));
        }

        /** Tabel dengan halaman; reload() memuat ulang halaman yang sedang dibuka. */
        function list(path, headers, toRow) {
            const box = el('div');
            let page = 1, query = {};
            const reload = async () => {
                const params = new URLSearchParams({ ...query, page });
                const data = await api('GET', `${path}?${params}`);
                const move = (label, target, enabled) => Object.assign(button(label, async () => { page = target; await reload(); }), { disabled: !enabled });
                box.replaceChildren(table(headers, data.data.map((item) => toRow(item, reload))), data.last_page > 1
                    ? el('div', { className: 'row' }, move('Sebelumnya', page - 1, page > 1), `Halaman ${page} dari ${data.last_page}`, move('Berikutnya', page + 1, page < data.last_page))
                    : '');
            };
            return { box, reload, filter: (values) => { query = values; page = 1; return reload(); } };
        }

        const years = async () => (await api('GET', 'academic-years')).data;
        const yearOptions = (items) => items.map((year) => [year.id, year.name + (year.is_active ? ' (aktif)' : '')]);
        const activeYear = (items) => (items.find((year) => year.is_active) ?? items[0])?.id;

        const screens = {
            async Pengguna(root) {
                const users = list('users', ['ID', 'Nama', 'Email', 'Peran', 'Status', ''], (user, reload) => [
                    user.id, user.name, user.email, user.role, user.is_active ? 'Aktif' : 'Nonaktif',
                    el('div', { className: 'row' },
                        button(user.is_active ? 'Nonaktifkan' : 'Aktifkan', async () => {
                            await api('PUT', `users/${user.id}`, { is_active: !user.is_active });
                            await reload();
                            return `${user.name} ${user.is_active ? 'dinonaktifkan' : 'diaktifkan'}.`;
                        }),
                        button('Reset password', async () => {
                            const password = prompt(`Password baru untuk ${user.name} (minimal 8 karakter)`);
                            if (!password) return '';
                            await api('PUT', `users/${user.id}`, { password });
                            return `Password ${user.name} diganti. Semua sesinya dikeluarkan.`;
                        })),
                ]);
                root.append(
                    el('h2', {}, 'Tambah pengguna'),
                    form([
                        { label: 'Nama', name: 'name', required: true },
                        { label: 'Email', name: 'email', type: 'email', required: true },
                        { label: 'Peran', name: 'role', options: ROLES.map((role) => [role, role]), value: 'guru' },
                        { label: 'Password', name: 'password', type: 'password', minLength: 8, required: true, autocomplete: 'new-password' },
                    ], 'Tambah', async (values, node) => {
                        const user = await api('POST', 'users', values);
                        node.reset();
                        await users.reload();
                        return `${user.name} ditambahkan sebagai ${user.role}.`;
                    }),
                    el('h2', {}, 'Daftar pengguna'),
                    form([
                        { label: 'Cari', name: 'q', type: 'search' },
                        { label: 'Peran', name: 'role', options: [['', 'Semua'], ...ROLES.map((role) => [role, role])] },
                    ], 'Saring', (values) => users.filter(values)),
                    users.box);
                await users.reload();
            },

            async Kelas(root) {
                const items = await years();
                const teachers = (await api('GET', 'users?role=guru&is_active=1')).data;
                const roster = el('div');
                const classrooms = list('classrooms', ['Kelas', 'Tingkat', 'Tahun ajaran', 'Wali kelas', 'Siswa', ''], (classroom) => [
                    classroom.name, classroom.grade_level, classroom.academic_year.name, classroom.homeroom_teacher?.name, classroom.enrollments_count,
                    button('Lihat siswa', () => openRoster(classroom)),
                ]);
                const openRoster = async (classroom) => {
                    const rows = await api('GET', `classrooms/${classroom.id}/enrollments`);
                    roster.replaceChildren(
                        el('h2', {}, `Siswa kelas ${classroom.name}`),
                        form([{ label: 'ID siswa, pisahkan dengan koma', name: 'ids', required: true }], 'Tempatkan', async ({ ids }) => {
                            const result = await api('POST', `classrooms/${classroom.id}/enrollments`, { student_ids: ids.split(',').map((id) => id.trim()).filter(Boolean) });
                            await openRoster(classroom);
                            await classrooms.reload();
                            return `${result.enrolled} siswa ditempatkan.`;
                        }),
                        table(['ID siswa', 'NIS', 'Nama'], rows.map(({ student }) => [student.id, student.nis, student.name])));
                };
                root.append(
                    el('h2', {}, 'Tambah tahun ajaran'),
                    form([
                        { label: 'Nama', name: 'name', placeholder: '2027/2028', required: true },
                        { label: 'Mulai', name: 'starts_on', type: 'date', required: true },
                        { label: 'Selesai', name: 'ends_on', type: 'date', required: true },
                        { label: 'Jadikan aktif', name: 'is_active', options: [['0', 'Tidak'], ['1', 'Ya']] },
                    ], 'Tambah', async (values) => {
                        const year = await api('POST', 'academic-years', values);
                        await show('Kelas');
                        return `Tahun ajaran ${year.name} ditambahkan.`;
                    }),
                    el('h2', {}, 'Tambah kelas'),
                    form([
                        { label: 'Tahun ajaran', name: 'academic_year_id', options: yearOptions(items), value: activeYear(items), required: true },
                        { label: 'Nama kelas', name: 'name', placeholder: 'VII-B', required: true },
                        { label: 'Tingkat', name: 'grade_level', type: 'number', min: 1, max: 13, required: true },
                        { label: 'Wali kelas', name: 'homeroom_teacher_id', options: [['', 'Belum ada'], ...teachers.map((user) => [user.id, user.name])] },
                    ], 'Tambah', async (values, node) => {
                        const classroom = await api('POST', 'classrooms', values);
                        node.reset();
                        await classrooms.reload();
                        return `Kelas ${classroom.name} ditambahkan.`;
                    }),
                    el('h2', {}, 'Daftar kelas'), classrooms.box, roster);
                await classrooms.reload();
            },

            async Siswa(root) {
                const students = list('students', ['ID', 'NIS', 'NISN', 'Nama', 'L/P', 'Status'], (student) =>
                    [student.id, student.nis, student.nisn, student.name, student.gender, student.status]);
                if (me.role === 'admin') {
                    const items = await years();
                    root.append(
                        el('h2', {}, 'Tambah siswa'),
                        form([
                            { label: 'NIS', name: 'nis', required: true },
                            { label: 'NISN (10 digit)', name: 'nisn', inputMode: 'numeric' },
                            { label: 'Nama', name: 'name', required: true },
                            { label: 'Jenis kelamin', name: 'gender', options: [['L', 'Laki-laki'], ['P', 'Perempuan']] },
                            { label: 'Tanggal lahir', name: 'birth_date', type: 'date' },
                        ], 'Tambah', async (values, node) => {
                            const student = await api('POST', 'students', values);
                            node.reset();
                            await students.reload();
                            return `${student.name} ditambahkan dengan ID ${student.id}.`;
                        }),
                        el('h2', {}, 'Impor dari CSV atau XLSX'),
                        el('p', {}, 'Kolom: nis, nama, jenis_kelamin (L/P), nisn, tanggal_lahir, kelas. Tiga kolom pertama wajib.'),
                        form([
                            { label: 'File', name: 'file', type: 'file', accept: '.csv,.xlsx', required: true },
                            { label: 'Tahun ajaran', name: 'academic_year_id', options: yearOptions(items), value: activeYear(items) },
                        ], 'Impor', async (values, node) => {
                            const body = new FormData();
                            Object.entries(values).forEach(([key, value]) => body.append(key, value));
                            const result = await api('POST', 'students/import', body);
                            node.reset();
                            await students.reload();
                            return [`${result.created} siswa baru, ${result.existing} sudah ada, ${result.enrolled} ditempatkan.`, ...result.warnings].join('\n');
                        }));
                }
                root.append(el('h2', {}, 'Daftar siswa'), form([{ label: 'Cari nama atau NIS', name: 'q', type: 'search' }], 'Cari', (values) => students.filter(values)), students.box);
                await students.reload();
            },

            async Presensi(root) {
                const classrooms = (await api('GET', 'classrooms')).data;
                if (!classrooms.length) return root.append(el('p', {}, 'Belum ada kelas yang bisa Anda isi.'));
                const sheet = el('div'), history = el('div');
                const statuses = ['hadir', 'sakit', 'izin', 'alpa'].map((status) => [status, status]);

                const draw = (title, info, classroomId, date, records) => {
                    const choices = new Map(records.filter((record) => record.editable).map((record) => {
                        const select = el('select', { ariaLabel: `Status ${record.student.name}` }, ...[['', 'belum diisi'], ...statuses].map(([value, text]) => el('option', { value }, text)));
                        select.value = record.status ?? '';
                        return [record, select];
                    }));
                    sheet.replaceChildren(
                        el('h2', {}, title), el('p', {}, info),
                        table(['NIS', 'Nama', 'Status'], records.map((record) => [record.student.nis, record.student.name, choices.get(record) ?? `${record.status} (sudah pindah kelas)`])),
                        records.length ? button('Simpan presensi', async () => {
                            const filled = [...choices].filter(([, select]) => select.value);
                            const result = await api('PUT', `classrooms/${classroomId}/attendance`, { date, records: filled.map(([record, select]) => ({ enrollment_id: record.enrollment_id, status: select.value, note: record.note })) });
                            await openSession(result.id);
                            await showHistory(classroomId);
                            return `Presensi #${result.id} tersimpan untuk ${result.saved} siswa.`;
                        }) : '');
                };

                const openSession = async (id) => {
                    const session = await api('GET', `attendance-sessions/${id}`);
                    draw(`Presensi #${session.id} · ${session.classroom.name} · ${session.date}`, `Dibuat oleh ${session.creator.name}.`, session.classroom.id, session.date, session.records);
                };

                const showHistory = async (classroomId) => {
                    const sessions = list(`classrooms/${classroomId}/attendance-sessions`, ['ID', 'Tanggal', 'Hadir', 'Dibuat oleh', ''], (session) => [
                        `#${session.id}`, session.date, `${session.present_count} dari ${session.attendances_count}`, session.creator.name,
                        button('Buka', () => openSession(session.id)),
                    ]);
                    history.replaceChildren(el('h2', {}, 'Riwayat presensi'), sessions.box);
                    await sessions.reload();
                };

                const picker = form([
                    { label: 'Kelas', name: 'classroom_id', options: classrooms.map((classroom) => [classroom.id, `${classroom.name} · ${classroom.academic_year.name}`]) },
                    { label: 'Tanggal', name: 'date', type: 'date', value: today, max: today, required: true },
                ], 'Buka presensi', async ({ classroom_id: id, date }) => {
                    const [existing] = (await api('GET', `classrooms/${id}/attendance-sessions?date=${date}`)).data;
                    if (existing) return openSession(existing.id);
                    const rows = await api('GET', `classrooms/${id}/enrollments`);
                    draw(`Presensi baru · ${date}`, rows.length ? 'Belum tersimpan. ID dibuat saat Anda menekan Simpan.' : 'Kelas ini belum memiliki siswa.', id, date,
                        rows.map((row) => ({ enrollment_id: row.id, student: row.student, status: 'hadir', editable: true })));
                });
                picker.elements.classroom_id.onchange = (event) => {
                    sheet.replaceChildren();
                    run(null, () => showHistory(event.target.value));
                };

                root.append(el('h2', {}, 'Buka atau buat presensi'), picker, sheet, history);
                await showHistory(classrooms[0].id);
            },

            async Tagihan(root) {
                const cashier = ['admin', 'bendahara'].includes(me.role);
                const lastPayment = el('div');
                const invoices = list('invoices', ['ID', 'Siswa', 'Periode', 'Nominal', 'Jatuh tempo', 'Status', ...(cashier ? [''] : [])], (invoice, reload) => [
                    invoice.id, invoice.enrollment.student.name, invoice.period, rupiah(invoice.amount), invoice.due_date,
                    { unpaid: 'Belum dibayar', partial: 'Dicicil', paid: 'Lunas' }[invoice.status],
                    ...(cashier ? [invoice.status === 'paid' ? '' : button('Bayar', async () => {
                        const amount = prompt(`Nominal pembayaran ${invoice.enrollment.student.name} (rupiah, tanpa titik)`);
                        if (!amount) return '';
                        const payment = await api('POST', `invoices/${invoice.id}/payments`, { amount, method: 'cash' });
                        lastPayment.replaceChildren(el('p', {}, `Pembayaran terakhir: ${payment.receipt_number}, ${rupiah(payment.amount)}. `, button('Batalkan pembayaran ini', async () => {
                            const reason = prompt('Alasan pembatalan');
                            if (!reason) return '';
                            await api('POST', `payments/${payment.id}/void`, { reason });
                            lastPayment.replaceChildren();
                            await reload();
                            return `Pembayaran ${payment.receipt_number} dibatalkan.`;
                        })));
                        await reload();
                        return `Pembayaran tersimpan dengan kuitansi ${payment.receipt_number}.`;
                    })] : []),
                ]);
                if (cashier) {
                    const items = await years();
                    root.append(el('h2', {}, 'Buat tagihan'), form([
                        { label: 'ID jenis tagihan (1 = SPP)', name: 'fee_type_id', type: 'number', min: 1, value: 1, required: true },
                        { label: 'Tahun ajaran', name: 'academic_year_id', options: yearOptions(items), value: activeYear(items), required: true },
                        { label: 'Periode', name: 'period', type: 'month', placeholder: 'YYYY-MM', value: today.slice(0, 7), required: true },
                        { label: 'Jatuh tempo', name: 'due_date', type: 'date', value: today, required: true },
                    ], 'Buat untuk semua siswa', async (values) => {
                        const result = await api('POST', 'invoices/generate', values);
                        await invoices.reload();
                        return `${result.created} tagihan baru dibuat.`;
                    }));
                }
                root.append(el('h2', {}, 'Daftar tagihan'), lastPayment, invoices.box);
                await invoices.reload();
            },

            async Dashboard(root) {
                const data = await api('GET', 'dashboard');
                const attendance = Object.entries(data.attendance_today).map(([status, total]) => `${status} ${total}`).join(', ');
                root.append(el('h2', {}, 'Ringkasan'), table(['Keterangan', 'Nilai'], [
                    ['Siswa aktif', data.active_students],
                    ['Presensi hari ini', attendance || 'Belum diisi'],
                    ['Tunggakan', rupiah(data.outstanding)],
                    ['Diterima bulan ini', rupiah(data.received_this_month)],
                ]));
            },

            async Pengaturan(root) {
                const { school, modules } = await api('GET', 'settings');
                const onOff = [['1', 'Menyala'], ['0', 'Mati']];
                root.append(el('h2', {}, 'Pengaturan sekolah'), form([
                    { label: 'Nama sekolah', name: 'name', value: school.name ?? '' },
                    { label: 'NPSN (8 digit)', name: 'npsn', value: school.npsn ?? '' },
                    { label: 'Alamat', name: 'address', value: school.address ?? '' },
                    { label: 'Telepon', name: 'phone', value: school.phone ?? '' },
                    { label: 'Modul presensi', name: 'attendance', options: onOff, value: modules.attendance ? '1' : '0' },
                    { label: 'Modul tagihan', name: 'billing', options: onOff, value: modules.billing ? '1' : '0' },
                ], 'Simpan', async ({ attendance, billing, ...profile }) => {
                    await api('PUT', 'settings', {
                        school: { name: null, npsn: null, address: null, phone: null, ...profile },
                        modules: { attendance: attendance === '1', billing: billing === '1' },
                    });
                    return 'Pengaturan disimpan.';
                }));
            },
        };

        const menus = {
            admin: ['Pengguna', 'Kelas', 'Siswa', 'Presensi', 'Tagihan', 'Dashboard', 'Pengaturan'],
            bendahara: ['Tagihan', 'Siswa'],
            guru: ['Presensi'],
            kepsek: ['Dashboard', 'Siswa', 'Tagihan'],
            ortu: ['Tagihan'],
        };

        async function show(name) {
            for (const tab of $('tabs').children) {
                tab.textContent === name ? tab.setAttribute('aria-current', 'page') : tab.removeAttribute('aria-current');
            }
            const root = el('section');
            $('main').replaceChildren(root);
            await screens[name](root);
        }

        function signOut() {
            sessionStorage.removeItem(TOKEN);
            me = null;
            $('account').hidden = $('tabs').hidden = true;
            const signIn = async (credentials) => {
                sessionStorage.setItem(TOKEN, (await api('POST', 'login', credentials)).token);
                await start();
            };
            $('main').replaceChildren(
                el('h2', {}, 'Masuk'),
                form([
                    { label: 'Email', name: 'email', type: 'email', required: true, autocomplete: 'username' },
                    { label: 'Password', name: 'password', type: 'password', required: true, autocomplete: 'current-password' },
                ], 'Masuk', signIn),
                el('h2', {}, 'Atau pilih akun demo'),
                el('div', { className: 'row' }, ...ROLES.map((role) => button(role, () => signIn({ email: `${role}@demo.test`, password: 'password' })))));
        }

        async function start() {
            try { me = await api('GET', 'me'); } catch (error) { signOut(); throw error; }
            $('who').textContent = `${me.name} (${me.role})`;
            $('tabs').replaceChildren(...menus[me.role].map((name) => button(name, () => show(name))));
            $('account').hidden = $('tabs').hidden = false;
            await show(menus[me.role][0]);
        }

        $('logout').onclick = () => run($('logout'), async () => {
            await api('POST', 'logout');
            signOut();
            return 'Anda sudah keluar.';
        });

        sessionStorage.getItem(TOKEN) ? run(null, start) : signOut();
    </script>
</body>
</html>
