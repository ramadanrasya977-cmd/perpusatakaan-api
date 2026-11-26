(() => {
    const apiBase = '/api';
    const state = {
        token: sessionStorage.getItem('perpus_token'),
        user: null,
        page: 'overview',
        books: [],
        members: [],
        loans: [],
    };

    const loginScreen = document.querySelector('#login-screen');
    const appShell = document.querySelector('#app-shell');
    const loginForm = document.querySelector('#login-form');
    const loginMessage = document.querySelector('#login-message');
    const notice = document.querySelector('#notice');
    const formDialog = document.querySelector('#form-dialog');
    const detailDialog = document.querySelector('#detail-dialog');
    const entityForm = document.querySelector('#entity-form');

    function today() {
        const date = new Date();
        const offset = date.getTimezoneOffset();
        return new Date(date.getTime() - offset * 60000).toISOString().slice(0, 10);
    }

    function dateAfter(days) {
        const date = new Date(`${today()}T00:00:00`);
        date.setDate(date.getDate() + days);
        const offset = date.getTimezoneOffset();
        return new Date(date.getTime() - offset * 60000).toISOString().slice(0, 10);
    }

    function messageFrom(response) {
        if (response.errors) {
            return Object.values(response.errors).flat().join(' ');
        }

        return response.message || 'Terjadi kesalahan. Silakan coba lagi.';
    }

    async function request(path, options = {}) {
        const headers = { Accept: 'application/json' };
        if (state.token) {
            headers.Authorization = `Bearer ${state.token}`;
        }
        if (options.body) {
            headers['Content-Type'] = 'application/json';
        }

        const response = await fetch(`${apiBase}${path}`, {
            method: options.method || 'GET',
            headers,
            body: options.body ? JSON.stringify(options.body) : undefined,
        });
        const result = await response.json();

        if (!response.ok) {
            const error = new Error(messageFrom(result));
            error.status = response.status;
            throw error;
        }

        return result;
    }

    function showNotice(message, type = 'success') {
        notice.textContent = message;
        notice.className = `notice notice-${type}`;
        notice.hidden = false;
        window.setTimeout(() => {
            notice.hidden = true;
        }, 5000);
    }

    function showLogin(message = '') {
        state.token = null;
        state.user = null;
        sessionStorage.removeItem('perpus_token');
        appShell.hidden = true;
        loginScreen.hidden = false;
        loginMessage.textContent = message;
    }

    async function enterDashboard() {
        loginScreen.hidden = true;
        appShell.hidden = false;

        try {
            const result = await request('/me');
            state.user = result.data;
            document.querySelector('#profile-name').textContent = state.user.name;
            document.querySelector('#profile-avatar').textContent = (state.user.name || 'A').charAt(0).toUpperCase();
            await showPage('overview');
        } catch (error) {
            showLogin(error.message);
        }
    }

    async function loadCollection(path) {
        const result = await request(`${path}?per_page=100`);
        return result.data.data;
    }

    async function loadOverview() {
        [state.books, state.members, state.loans] = await Promise.all([
            loadCollection('/books'),
            loadCollection('/members'),
            loadCollection('/loans'),
        ]);

        document.querySelector('#stat-books').textContent = state.books.length;
        document.querySelector('#stat-members').textContent = state.members.length;
        document.querySelector('#stat-borrowed').textContent = state.loans.filter((loan) => loan.status === 'borrowed').length;
        renderRecentLoans();
    }

    function setPageTitle(page) {
        const titles = {
            overview: ['DASHBOARD', 'Ringkasan'],
            books: ['KOLEKSI', 'Buku'],
            members: ['PEMUSTAKA', 'Anggota'],
            loans: ['SIRKULASI', 'Peminjaman'],
        };
        document.querySelector('#page-eyebrow').textContent = titles[page][0];
        document.querySelector('#page-heading').textContent = titles[page][1];
    }

    async function showPage(page) {
        state.page = page;
        document.querySelectorAll('.page-view').forEach((view) => {
            view.hidden = view.id !== `page-${page}`;
        });
        document.querySelectorAll('.nav-item[data-page]').forEach((button) => {
            button.classList.toggle('active', button.dataset.page === page);
        });
        setPageTitle(page);

        if (page === 'overview') {
            await loadOverview();
        } else if (page === 'books') {
            state.books = await loadCollection('/books');
            renderBooks();
        } else if (page === 'members') {
            state.members = await loadCollection('/members');
            renderMembers();
        } else if (page === 'loans') {
            state.loans = await loadCollection('/loans');
            renderLoans();
        }
    }

    function filtered(items, fields, searchSelector) {
        const search = document.querySelector(searchSelector).value.trim().toLowerCase();
        if (!search) {
            return items;
        }

        return items.filter((item) => fields.some((field) => String(field(item) || '').toLowerCase().includes(search)));
    }

    function makeCell(row, value) {
        const cell = document.createElement('td');
        cell.textContent = value === null || value === undefined || value === '' ? '—' : value;
        row.append(cell);
        return cell;
    }

    function makeButton(label, className, action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = className;
        button.textContent = label;
        button.addEventListener('click', action);
        return button;
    }

    function actionCell(row, buttons) {
        const cell = document.createElement('td');
        cell.className = 'action-cell';
        buttons.forEach((button) => cell.append(button));
        row.append(cell);
    }

    function toggleEmpty(selector, isEmpty) {
        document.querySelector(selector).hidden = !isEmpty;
    }

    function renderBooks() {
        const body = document.querySelector('#books-table');
        body.replaceChildren();
        const books = filtered(state.books, [
            (book) => book.code,
            (book) => book.title,
            (book) => book.author,
            (book) => book.category,
        ], '#book-search');

        books.forEach((book) => {
            const row = document.createElement('tr');
            makeCell(row, book.code);
            makeCell(row, book.title);
            makeCell(row, book.author);
            makeCell(row, book.category);
            makeCell(row, book.stock);
            actionCell(row, [
                makeButton('Detail', 'text-button', () => showDetails('Buku', book)),
                makeButton('Ubah', 'text-button', () => openForm('book', book)),
                makeButton('Hapus', 'text-button text-danger', () => deleteRecord('books', book.id, book.title)),
            ]);
            body.append(row);
        });
        toggleEmpty('#books-empty', books.length === 0);
    }

    function renderMembers() {
        const body = document.querySelector('#members-table');
        body.replaceChildren();
        const members = filtered(state.members, [
            (member) => member.member_number,
            (member) => member.name,
            (member) => member.address,
        ], '#member-search');

        members.forEach((member) => {
            const row = document.createElement('tr');
            makeCell(row, member.member_number);
            makeCell(row, member.name);
            makeCell(row, member.address);
            makeCell(row, member.contact);
            actionCell(row, [
                makeButton('Detail', 'text-button', () => showDetails('Anggota', member)),
                makeButton('Ubah', 'text-button', () => openForm('member', member)),
                makeButton('Hapus', 'text-button text-danger', () => deleteRecord('members', member.id, member.name)),
            ]);
            body.append(row);
        });
        toggleEmpty('#members-empty', members.length === 0);
    }

    function renderLoans() {
        const body = document.querySelector('#loans-table');
        body.replaceChildren();

        state.loans.forEach((loan) => {
            const row = document.createElement('tr');
            makeCell(row, loan.member?.name);
            makeCell(row, loan.book?.title);
            makeCell(row, loan.loan_date);
            makeCell(row, loan.due_date);
            makeCell(row, loan.returned_at);
            const status = makeCell(row, loan.status === 'returned' ? 'Dikembalikan' : 'Dipinjam');
            status.replaceChildren();
            const badge = document.createElement('span');
            badge.className = `status-badge ${loan.status === 'returned' ? 'status-returned' : 'status-borrowed'}`;
            badge.textContent = loan.status === 'returned' ? 'Dikembalikan' : 'Dipinjam';
            status.append(badge);

            const actions = loan.status === 'borrowed'
                ? [makeButton('Kembalikan', 'text-button', () => returnLoan(loan))]
                : [];
            actionCell(row, actions);
            body.append(row);
        });
        toggleEmpty('#loans-empty', state.loans.length === 0);
    }

    function renderRecentLoans() {
        const body = document.querySelector('#recent-loans');
        body.replaceChildren();
        const recent = [...state.loans].slice(0, 5);

        recent.forEach((loan) => {
            const row = document.createElement('tr');
            makeCell(row, loan.member?.name);
            makeCell(row, loan.book?.title);
            makeCell(row, loan.loan_date);
            makeCell(row, loan.due_date);
            const cell = makeCell(row, '');
            const badge = document.createElement('span');
            badge.className = `status-badge ${loan.status === 'returned' ? 'status-returned' : 'status-borrowed'}`;
            badge.textContent = loan.status === 'returned' ? 'Dikembalikan' : 'Dipinjam';
            cell.append(badge);
            body.append(row);
        });
        toggleEmpty('#recent-empty', recent.length === 0);
    }

    function addField(container, field) {
        const label = document.createElement('label');
        label.className = 'form-field';
        const caption = document.createElement('span');
        caption.textContent = field.label;
        label.append(caption);

        let input;
        if (field.type === 'select') {
            input = document.createElement('select');
            input.add(new Option('Pilih...', ''));
            field.options.forEach((option) => input.add(new Option(option.label, option.value)));
        } else {
            input = document.createElement('input');
            input.type = field.type || 'text';
        }
        input.name = field.name;
        input.required = field.required !== false;
        if (field.value !== undefined) input.value = field.value;
        if (field.min !== undefined) input.min = field.min;
        if (field.max !== undefined) input.max = field.max;
        label.append(input);
        container.append(label);
    }

    function openForm(kind, record = null) {
        const container = document.querySelector('#form-fields');
        container.replaceChildren();
        entityForm.dataset.kind = kind;
        entityForm.dataset.id = record?.id || '';
        const isEdit = Boolean(record);
        const title = kind === 'book' ? 'buku' : kind === 'member' ? 'anggota' : 'peminjaman';
        document.querySelector('#dialog-eyebrow').textContent = isEdit ? 'UBAH DATA' : 'DATA BARU';
        document.querySelector('#dialog-title').textContent = `${isEdit ? 'Ubah' : 'Tambah'} ${title}`;

        if (kind === 'book') {
            [
                { name: 'code', label: 'Kode buku', value: record?.code },
                { name: 'title', label: 'Judul', value: record?.title },
                { name: 'author', label: 'Penulis', value: record?.author },
                { name: 'publisher', label: 'Penerbit', value: record?.publisher },
                { name: 'publication_year', label: 'Tahun terbit', type: 'number', min: 1000, max: new Date().getFullYear() + 1, value: record?.publication_year },
                { name: 'category', label: 'Kategori', value: record?.category },
                { name: 'stock', label: 'Stok', type: 'number', min: 0, value: record?.stock ?? 0 },
            ].forEach((field) => addField(container, field));
        } else if (kind === 'member') {
            [
                { name: 'member_number', label: 'Nomor anggota', value: record?.member_number },
                { name: 'name', label: 'Nama lengkap', value: record?.name },
                { name: 'address', label: 'Alamat', value: record?.address },
                { name: 'contact', label: 'Kontak', value: record?.contact },
            ].forEach((field) => addField(container, field));
        } else {
            const availableBooks = state.books.filter((book) => book.stock > 0);
            [
                {
                    name: 'member_id',
                    label: 'Anggota',
                    type: 'select',
                    options: state.members.map((member) => ({ value: member.id, label: `${member.member_number} — ${member.name}` })),
                },
                {
                    name: 'book_id',
                    label: 'Buku (stok tersedia)',
                    type: 'select',
                    options: availableBooks.map((book) => ({ value: book.id, label: `${book.code} — ${book.title} (stok ${book.stock})` })),
                },
                { name: 'loan_date', label: 'Tanggal pinjam', type: 'date', value: today(), max: today() },
                { name: 'due_date', label: 'Tanggal jatuh tempo', type: 'date', value: dateAfter(14), min: today() },
            ].forEach((field) => addField(container, field));
        }

        formDialog.showModal();
    }

    function showDetails(title, record) {
        const content = document.querySelector('#detail-content');
        content.replaceChildren();
        document.querySelector('#detail-dialog h2').textContent = `Detail ${title.toLowerCase()}`;
        Object.entries(record).forEach(([key, value]) => {
            if (value && typeof value === 'object') return;
            const term = document.createElement('dt');
            term.textContent = key.replaceAll('_', ' ');
            const description = document.createElement('dd');
            description.textContent = value ?? '—';
            content.append(term, description);
        });
        detailDialog.showModal();
    }

    async function deleteRecord(collection, id, label) {
        if (!window.confirm(`Hapus "${label}"?`)) return;

        try {
            const result = await request(`/${collection}/${id}`, { method: 'DELETE' });
            showNotice(result.message);
            await showPage(state.page);
        } catch (error) {
            showNotice(error.message, 'error');
        }
    }

    async function returnLoan(loan) {
        if (!window.confirm(`Catat pengembalian buku "${loan.book?.title}"?`)) return;

        try {
            const result = await request(`/loans/${loan.id}/return`, {
                method: 'POST',
                body: { returned_at: today() },
            });
            showNotice(result.message);
            await showPage(state.page);
        } catch (error) {
            showNotice(error.message, 'error');
        }
    }

    function formDataToObject(form) {
        const data = Object.fromEntries(new FormData(form).entries());
        ['publication_year', 'stock', 'member_id', 'book_id'].forEach((key) => {
            if (data[key] !== undefined) data[key] = Number(data[key]);
        });
        return data;
    }

    loginForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        loginMessage.textContent = '';
        const data = Object.fromEntries(new FormData(loginForm).entries());

        try {
            const result = await request('/login', { method: 'POST', body: data });
            state.token = result.data.token;
            sessionStorage.setItem('perpus_token', state.token);
            await enterDashboard();
        } catch (error) {
            loginMessage.textContent = error.message;
        }
    });

    entityForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const kind = entityForm.dataset.kind;
        const id = entityForm.dataset.id;
        const collection = kind === 'book' ? 'books' : kind === 'member' ? 'members' : 'loans';
        const method = id ? 'PATCH' : 'POST';

        try {
            const result = await request(`/${collection}${id ? `/${id}` : ''}`, {
                method,
                body: formDataToObject(entityForm),
            });
            formDialog.close();
            showNotice(result.message);
            await showPage(state.page);
        } catch (error) {
            showNotice(error.message, 'error');
        }
    });

    document.querySelectorAll('.nav-item[data-page]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await showPage(button.dataset.page);
            } catch (error) {
                showNotice(error.message, 'error');
            }
        });
    });

    document.querySelectorAll('[data-go-page]').forEach((button) => {
        button.addEventListener('click', () => showPage(button.dataset.goPage));
    });

    document.querySelector('#add-book').addEventListener('click', () => openForm('book'));
    document.querySelector('#add-member').addEventListener('click', () => openForm('member'));
    document.querySelector('#add-loan').addEventListener('click', async () => {
        try {
            [state.books, state.members] = await Promise.all([
                loadCollection('/books'),
                loadCollection('/members'),
            ]);
            openForm('loan');
        } catch (error) {
            showNotice(error.message, 'error');
        }
    });

    document.querySelector('#book-search').addEventListener('input', renderBooks);
    document.querySelector('#member-search').addEventListener('input', renderMembers);
    document.querySelector('#close-dialog').addEventListener('click', () => formDialog.close());
    document.querySelector('#cancel-dialog').addEventListener('click', () => formDialog.close());
    document.querySelector('#close-detail').addEventListener('click', () => detailDialog.close());

    document.querySelector('#logout-button').addEventListener('click', async () => {
        try {
            await request('/logout', { method: 'POST' });
            showLogin();
        } catch (error) {
            showNotice(error.message, 'error');
        }
    });

    if (state.token) {
        enterDashboard();
    }
})();
