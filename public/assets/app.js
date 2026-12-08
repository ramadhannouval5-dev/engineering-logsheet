window.lucide?.createIcons();

const navigation = document.querySelector('#navigation');
const menu = document.querySelector('[data-menu]');
const backdrop = document.querySelector('[data-close-menu]');
const mobile = window.matchMedia('(max-width: 780px)');

function setMenu(open, focus = false) {
    document.body.classList.toggle('menu-open', open);
    menu.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    backdrop.hidden = !open;
    if (focus) {
        (open ? navigation.querySelector('a') : menu).focus();
    }
}

if (menu) {
    menu.addEventListener('click', () => setMenu(backdrop.hidden, true));
    backdrop.addEventListener('click', () => setMenu(false, true));
    mobile.addEventListener('change', () => setMenu(false));
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !backdrop.hidden) {
            setMenu(false, true);
        }
        if (event.key === 'Tab' && !backdrop.hidden) {
            const links = [...navigation.querySelectorAll('a, summary')].filter(element => element.getClientRects().length);
            const first = links[0];
            const last = links.at(-1);
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
}

document.querySelector('[data-password]')?.addEventListener('click', event => {
    const button = event.currentTarget;
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed', String(show));
    button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    const icon = document.createElement('i');
    icon.dataset.lucide = show ? 'eye-off' : 'eye';
    button.replaceChildren(icon);
    window.lucide?.createIcons();
});

document.querySelectorAll('[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
});

const canvas = document.querySelector('#reading-trend');
if (canvas) {
    const values = JSON.parse(canvas.dataset.values).map(Number);
    const labels = JSON.parse(canvas.dataset.labels);
    const context = canvas.getContext('2d');

    function drawTrend() {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        if (!width || !height) {
            return;
        }

        const scale = window.devicePixelRatio || 1;
        canvas.width = width * scale;
        canvas.height = height * scale;
        context.scale(scale, scale);
        context.font = '12px "DM Sans", sans-serif';

        const low = Math.min(...values);
        const high = Math.max(...values);
        const padding = Math.max((high - low) * 0.15, Math.max(Math.abs(high), 1) * 0.005);
        const minimum = low - padding;
        const maximum = high + padding;
        const format = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 2});
        const left = Math.max(context.measureText(format.format(minimum)).width, context.measureText(format.format(maximum)).width) + 12;
        const right = width - 24;
        const top = 12;
        const bottom = height - 27;
        const x = index => left + (values.length === 1 ? 0.5 : index / (values.length - 1)) * (right - left);
        const y = value => bottom - (value - minimum) / (maximum - minimum) * (bottom - top);

        context.fillStyle = '#625e74';
        context.strokeStyle = '#e8e4f1';
        context.textBaseline = 'middle';
        context.textAlign = 'right';
        for (let i = 0; i <= 4; i += 1) {
            const tick = minimum + (maximum - minimum) * i / 4;
            context.fillText(format.format(tick), left - 8, y(tick));
            context.beginPath();
            context.moveTo(left, y(tick));
            context.lineTo(right, y(tick));
            context.stroke();
        }

        const gradient = context.createLinearGradient(0, top, 0, bottom);
        gradient.addColorStop(0, '#856ce950');
        gradient.addColorStop(1, '#856ce905');
        context.beginPath();
        values.forEach((value, index) => index === 0 ? context.moveTo(x(index), y(value)) : context.lineTo(x(index), y(value)));
        context.lineTo(x(values.length - 1), bottom);
        context.lineTo(x(0), bottom);
        context.closePath();
        context.fillStyle = gradient;
        context.fill();

        context.beginPath();
        values.forEach((value, index) => index === 0 ? context.moveTo(x(index), y(value)) : context.lineTo(x(index), y(value)));
        context.strokeStyle = '#6953d0';
        context.lineWidth = 2;
        context.stroke();
        context.fillStyle = '#6953d0';
        values.forEach((value, index) => {
            context.beginPath();
            context.arc(x(index), y(value), 2.8, 0, Math.PI * 2);
            context.fill();
        });

        context.fillStyle = '#625e74';
        context.textAlign = 'center';
        const slots = Math.min(Math.max(2, Math.floor((right - left) / 54)), labels.length);
        for (let i = 0; i < slots; i += 1) {
            const index = slots === 1 ? 0 : Math.round(i * (labels.length - 1) / (slots - 1));
            context.fillText(labels[index], x(index), bottom + 15);
        }
    }

    new ResizeObserver(drawTrend).observe(canvas);
    document.fonts.ready.then(drawTrend);
}
