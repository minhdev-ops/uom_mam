const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function voteBox(root) {
    if (root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    root.querySelectorAll('[data-vote]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const ideaId = root.dataset.ideaId;
            const criterion = btn.dataset.vote;
            const active = btn.dataset.active === '1';
            const url = `/ideas/${ideaId}/votes/${criterion}`;
            const errorBox = root.querySelector('[data-vote-error]');
            const countEl = btn.querySelector('[data-vote-count]');
            const previous = { active, count: countEl?.textContent ?? '' };

            btn.dataset.active = active ? '0' : '1';
            btn.setAttribute('aria-pressed', active ? 'false' : 'true');
            btn.classList.toggle('is-active', !active);
            btn.classList.add('uom-pop');
            setTimeout(() => btn.classList.remove('uom-pop'), 260);
            if (countEl) countEl.textContent = String(Math.max(0, Number(previous.count) + (active ? -1 : 1)));

            try {
                const response = await fetch(url, {
                    method: active ? 'DELETE' : 'PUT',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json',
                    },
                });

                if (!response.ok) {
                    const body = await response.json().catch(() => ({}));
                    throw new Error(body.message ?? 'Không bỏ phiếu được.');
                }

                const data = await response.json();
                if (countEl) countEl.textContent = String(data.count);
                btn.dataset.active = data.active ? '1' : '0';
                btn.setAttribute('aria-pressed', data.active ? 'true' : 'false');
                btn.classList.toggle('is-active', data.active);
                if (errorBox) errorBox.textContent = '';
            } catch (error) {
                btn.dataset.active = previous.active ? '1' : '0';
                btn.setAttribute('aria-pressed', previous.active ? 'true' : 'false');
                btn.classList.toggle('is-active', previous.active);
                if (countEl) countEl.textContent = previous.count;
                if (errorBox) errorBox.textContent = error.message + ' Thử lại nhé.';
            }
        });
    });
}

function composer(root) {
    if (root.dataset.bound === '1') return;
    root.dataset.bound = '1';

    const form = root.querySelector('[data-autosave]') ?? root.closest('form') ?? root.querySelector('form');
    const status = root.querySelector('[data-save-status]') ?? document.querySelector('[data-save-status]');
    const conflict = root.querySelector('[data-conflict]');
    const lockInput = form?.querySelector('input[name="lock_version"]');
    let timer = null;
    let dirty = false;

    const save = async () => {
        if (!form || !form.hasAttribute('data-autosave')) return true;
        clearTimeout(timer);
        dirty = false;
        if (status) status.textContent = 'Đang lưu…';
        try {
            const payload = new FormData(form);
            payload.set('autosave', '1');
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
                body: payload,
            });

            if (!response.headers.get('content-type')?.includes('application/json')) {
                dirty = true;
                if (status) status.textContent = 'Chưa lưu được — thử lại nhé.';
                return false;
            }

            if (response.status === 409) {
                const data = await response.json().catch(() => ({}));
                if (conflict) conflict.hidden = false;
                if (lockInput && data.lock_version) lockInput.value = String(data.lock_version);
                if (status) status.textContent = 'Có thay đổi ở nơi khác.';
                return false;
            }

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                dirty = true;
                const message = data.message ?? Object.values(data.errors ?? {}).flat()[0] ?? 'Chưa lưu được.';
                if (status) status.textContent = message;
                return false;
            }

            if (lockInput && data.lock_version) lockInput.value = String(data.lock_version);
            if (status) status.textContent = 'Đã lưu lúc ' + new Date().toLocaleTimeString('vi-VN');
            if (conflict) conflict.hidden = true;
            return true;
        } catch (error) {
            dirty = true;
            if (status) status.textContent = 'Mất kết nối. Nội dung vẫn được giữ trên máy.';
            return false;
        }
    };

    const schedule = () => {
        dirty = true;
        clearTimeout(timer);
        if (status) status.textContent = 'Đang chờ lưu…';
        timer = setTimeout(save, 10000);
    };

    if (form) {
        form.querySelectorAll('textarea, input[type="text"], input[type="url"]').forEach((field) => {
            field.addEventListener('input', schedule);
        });
        form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach((field) => {
            field.addEventListener('change', schedule);
        });
    }

    root.querySelector('[data-save-now]')?.addEventListener('click', () => save());

    form?.querySelectorAll('[data-counter]').forEach((counter) => {
        const field = form.querySelector(`[name="${counter.dataset.counter}"]`);
        if (!field) return;
        const max = Number(counter.dataset.max);
        const min = Number(counter.dataset.min ?? 0);
        const warn = form.querySelector(`[data-counter-warning="${counter.dataset.counter}"]`);
        const update = () => {
            const length = field.value.length;
            counter.textContent = `${length}/${max}`;
            const tooShort = length < min;
            const tooLong = length > max;
            const bad = tooLong || (length > 0 && tooShort);
            counter.classList.toggle('text-coral-600', bad);
            counter.classList.toggle('font-semibold', bad);
            if (warn) {
                if (tooShort) {
                    warn.textContent = length === 0
                        ? `Cần nhập ít nhất ${min} ký tự (đang chưa có chữ nào).`
                        : `Còn thiếu ${min - length} ký tự nữa mới đủ tối thiểu ${min} ký tự.`;
                    warn.classList.remove('hidden');
                } else if (tooLong) {
                    warn.textContent = `Vượt quá ${max} ký tự — bớt ${length - max} ký tự để lưu được.`;
                    warn.classList.remove('hidden');
                } else {
                    warn.classList.add('hidden');
                }
            }
        };
        field.addEventListener('input', update);
        update();
    });

    form?.querySelectorAll('input[type="checkbox"][name="tag_ids[]"]').forEach((box) => {
        box.addEventListener('change', () => {
            const boxes = [...form.querySelectorAll('input[type="checkbox"][name="tag_ids[]"]')];
            const checked = boxes.filter((b) => b.checked);
            boxes.forEach((b) => { b.disabled = !b.checked && checked.length >= 3; });
        });
    });

    root._flushSave = save;
}

function flushBeforeSubmit() {
    document.querySelectorAll('form[data-flush-form]').forEach((publishForm) => {
        if (publishForm.dataset.bound === '1') return;
        publishForm.dataset.bound = '1';
        publishForm.addEventListener('submit', async (event) => {
            if (publishForm.dataset.flushing === '1') return;
            const source = document.getElementById(publishForm.dataset.flushForm);
            const composerRoot = source?.closest('[data-composer]') ?? document.querySelector('[data-composer]');
            if (!source || !composerRoot || typeof composerRoot._flushSave !== 'function') return;
            event.preventDefault();
            publishForm.dataset.flushing = '1';
            const ok = await composerRoot._flushSave();
            if (!ok) {
                publishForm.dataset.flushing = '0';
                return;
            }
            if (typeof publishForm.onsubmit === 'function' && publishForm.onsubmit() === false) {
                publishForm.dataset.flushing = '0';
                return;
            }
            publishForm.dataset.flushing = '2';
            publishForm.submit();
        });
    });
}

function boot() {
    document.querySelectorAll('[data-vote-box]').forEach(voteBox);
    document.querySelectorAll('[data-composer]').forEach(composer);
    flushBeforeSubmit();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}
