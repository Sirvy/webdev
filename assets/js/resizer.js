
(function(){
    const MIN = 120;
    const MAX = 800;
    let lastWidth = 350;

    function root(){ return document.querySelector('.fm'); }
    function toolbar(){ return document.querySelector('.fm-toolbar'); }

    function ensureResizer(){
        if (document.getElementById('fm-resizer')) return;
        const fm = root();
        if (!fm) return;
        const aside = fm.querySelector('aside.fm-sidebar');
        const res = document.createElement('div');
        res.id = 'fm-resizer';
        res.className = 'fm-resizer';

        if (aside && aside.nextSibling) fm.insertBefore(res, aside.nextSibling);
        else fm.appendChild(res);
        attach(res);
    }

    function setWidth(px){
        const fm = root();
        if (!fm) return;
        const w = Math.max(MIN, Math.min(MAX, Math.round(px)));
        fm.style.setProperty('--fm-sidebar-width', w + 'px');
        lastWidth = w;
    }

    function toggle(){
        const fm = root();
        if (!fm) return;
        const btn = document.getElementById('fm-btn-toggle');
        if (fm.classList.contains('sidebar-collapsed')){
            fm.classList.remove('sidebar-collapsed');
            setWidth(lastWidth || 350);
            if (btn) btn.textContent = 'Hide';
        } else {
            fm.classList.add('sidebar-collapsed');
            if (btn) btn.textContent = 'Show';
        }
    }

    function attach(resizer){
        let dragging = false;
        let startX = 0;
        let startW = 0;

        function down(e){
            e.preventDefault();
            dragging = true;
            startX = (e.touches ? e.touches[0].clientX : e.clientX);

            const fm = root();
            const v = getComputedStyle(fm).getPropertyValue('--fm-sidebar-width').trim();
            startW = parseInt(v, 10) || fm.querySelector('aside.fm-sidebar').offsetWidth || 350;
            document.body.style.userSelect = 'none';
            window.addEventListener('mousemove', move);
            window.addEventListener('mouseup', up);
            window.addEventListener('touchmove', move, { passive: false });
            window.addEventListener('touchend', up);

            if (fm.classList.contains('sidebar-collapsed')) fm.classList.remove('sidebar-collapsed');
        }

        function move(e){
            if (!dragging) return;
            e.preventDefault();
            const clientX = (e.touches ? e.touches[0].clientX : e.clientX);
            const dx = clientX - startX;
            setWidth(startW + dx);
        }

        function up(){
            if (!dragging) return;
            dragging = false;
            document.body.style.userSelect = '';
            window.removeEventListener('mousemove', move);
            window.removeEventListener('mouseup', up);
            window.removeEventListener('touchmove', move);
            window.removeEventListener('touchend', up);
        }

        resizer.addEventListener('mousedown', down);
        resizer.addEventListener('touchstart', down, { passive: false });
        resizer.addEventListener('dblclick', (e) => {
            e.stopPropagation();
            toggle();
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        ensureResizer();

        const fm = root();
        if (fm) {
            const v = getComputedStyle(fm).getPropertyValue('--fm-sidebar-width').trim();
            const parsed = parseInt(v,10);
            if (!isNaN(parsed)) lastWidth = parsed;
            else lastWidth = 350;
            setWidth(lastWidth);
        }
    });
})();