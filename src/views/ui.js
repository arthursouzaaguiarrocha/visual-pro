/* Visual Pro — comportamentos da interface (substitui o JS do Bootstrap).
   Atributos de marcação:
     data-open="#id"           abre o modal #id
     data-close                fecha o modal em que o botão está
     data-toggle="#id"         mostra/oculta o bloco #id (.collapse)
     data-dismiss-alert        remove o alerta em que o botão está
   Eventos do modal: 'modal:show' e 'modal:hidden' (borbulham no próprio .modal). */
(function () {
    'use strict';
    var stack = [];
    var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

    function scrollbarWidth() { return window.innerWidth - document.documentElement.clientWidth; }

    function openModal(modal, trigger) {
        if (!modal || modal.classList.contains('show')) return;
        modal.dispatchEvent(new CustomEvent('modal:show', { bubbles: true, detail: { trigger: trigger || null } }));

        if (!stack.length) {
            var sw = scrollbarWidth();
            if (sw > 0) document.body.style.paddingRight = sw + 'px';
            document.body.classList.add('modal-open');
        }
        var backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop';
        document.body.appendChild(backdrop);
        backdrop.style.zIndex = String(1050 + stack.length * 20);
        modal.style.zIndex = String(1055 + stack.length * 20);

        modal._backdrop = backdrop;
        modal._returnFocus = trigger || document.activeElement;
        modal.style.display = 'block';
        modal.removeAttribute('aria-hidden');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('role', 'dialog');
        if (!modal.hasAttribute('tabindex')) modal.setAttribute('tabindex', '-1');
        stack.push(modal);

        void modal.offsetWidth; // força o navegador a aplicar o estado inicial antes da animação
        modal.classList.add('show');
        backdrop.classList.add('show');
        modal.focus({ preventScroll: true });
    }

    function closeModal(modal) {
        if (!modal || !modal.classList.contains('show')) return;
        modal.classList.remove('show');
        if (modal._backdrop) modal._backdrop.classList.remove('show');
        stack = stack.filter(function (m) { return m !== modal; });

        var done = false;
        function finish() {
            if (done) return;
            done = true;
            modal.style.display = 'none';
            modal.setAttribute('aria-hidden', 'true');
            modal.removeAttribute('aria-modal');
            if (modal._backdrop) { modal._backdrop.remove(); modal._backdrop = null; }
            if (!stack.length) {
                document.body.classList.remove('modal-open');
                document.body.style.paddingRight = '';
            }
            var back = modal._returnFocus;
            if (back && typeof back.focus === 'function' && document.contains(back)) back.focus({ preventScroll: true });
            modal.dispatchEvent(new CustomEvent('modal:hidden', { bubbles: true }));
        }
        modal.addEventListener('transitionend', function h(e) {
            if (e.target === modal) { modal.removeEventListener('transitionend', h); finish(); }
        });
        setTimeout(finish, 260); // garantia caso a transição não dispare (ex.: movimento reduzido)
    }

    // fechar ao clicar fora da caixa (só se o clique começou e terminou no fundo)
    var downOnBackdrop = false;
    document.addEventListener('mousedown', function (e) {
        downOnBackdrop = e.target.classList && e.target.classList.contains('modal');
    });

    document.addEventListener('click', function (e) {
        var t = e.target;
        if (!t.closest) return;

        var opener = t.closest('[data-open]');
        if (opener) {
            var target = document.querySelector(opener.getAttribute('data-open'));
            if (target) { e.preventDefault(); openModal(target, opener); }
            return;
        }

        var closer = t.closest('[data-close]');
        if (closer) { closeModal(closer.closest('.modal')); return; }

        var toggler = t.closest('[data-toggle]');
        if (toggler) {
            var block = document.querySelector(toggler.getAttribute('data-toggle'));
            if (block) {
                var show = block.classList.toggle('show');
                toggler.setAttribute('aria-expanded', show ? 'true' : 'false');
            }
            return;
        }

        var dismiss = t.closest('[data-dismiss-alert]');
        if (dismiss) {
            var alertBox = dismiss.closest('.alert');
            if (alertBox) {
                alertBox.classList.remove('show');
                setTimeout(function () { alertBox.remove(); }, 200);
            }
            return;
        }

        if (t.classList.contains('modal') && downOnBackdrop) closeModal(t);
    });

    document.addEventListener('keydown', function (e) {
        var top = stack[stack.length - 1];
        if (!top) return;
        if (e.key === 'Escape') { closeModal(top); return; }
        if (e.key === 'Tab') { // mantém o foco dentro do modal
            var items = Array.prototype.filter.call(top.querySelectorAll(FOCUSABLE), function (el) { return el.offsetParent !== null; });
            if (!items.length) { e.preventDefault(); return; }
            var first = items[0], last = items[items.length - 1];
            if (e.shiftKey && (document.activeElement === first || document.activeElement === top)) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    });

    // API opcional para outros scripts da página
    window.UI = { openModal: openModal, closeModal: closeModal };
})();
