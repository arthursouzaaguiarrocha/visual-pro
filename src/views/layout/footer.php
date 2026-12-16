                <footer class="text-secondary small text-center mt-4 pt-3 border-top">Visual Pro · Gestão de comunicação visual</footer>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        (() => {
            // Ponte simples para atributos data-open / data-close / data-toggle usados nos módulos
            document.addEventListener('click', (e) => {
                const opener = e.target.closest('[data-open]');
                if (opener && window.bootstrap) {
                    const target = document.querySelector(opener.getAttribute('data-open'));
                    if (target) {
                        e.preventDefault();
                        bootstrap.Modal.getOrCreateInstance(target).show();
                    }
                    return;
                }
                const closer = e.target.closest('[data-close]');
                if (closer && window.bootstrap) {
                    const modal = closer.closest('.modal');
                    if (modal) bootstrap.Modal.getOrCreateInstance(modal).hide();
                    return;
                }
                const toggler = e.target.closest('[data-toggle]');
                if (toggler && window.bootstrap) {
                    const block = document.querySelector(toggler.getAttribute('data-toggle'));
                    if (block) bootstrap.Collapse.getOrCreateInstance(block).toggle();
                }
            });

            // Pesquisa independente por tabela/módulo
            const moduleInputs = [];
            document.querySelectorAll('.table-responsive').forEach((wrap) => {
                const table = wrap.querySelector('table');
                if (!table || !table.tBodies.length) return;
                if (wrap.closest('form') || wrap.closest('.modal')) return;
                const tbody = table.tBodies[0];
                const rows = Array.from(tbody.rows);
                if (!rows.length) return;
                const toolbar = document.createElement('div');
                toolbar.className = 'search-toolbar';
                const label = document.createElement('div');
                label.className = 'module-search-wrap';
                const icon = document.createElement('span');
                icon.className = 'search-icon';
                icon.innerHTML = '<i class="bi bi-search" aria-hidden="true"></i>';
                const input = document.createElement('input');
                input.type = 'search';
                input.className = 'form-control form-control-sm module-search';
                input.placeholder = 'Pesquisar neste módulo...';
                input.setAttribute('aria-label', 'Pesquisar nesta tabela');
                label.append(icon, input);
                const count = document.createElement('span');
                count.className = 'search-count';
                count.setAttribute('aria-live', 'polite');
                toolbar.append(label, count);
                wrap.parentNode.insertBefore(toolbar, wrap);
                const empty = document.createElement('div');
                empty.className = 'empty-search';
                empty.textContent = 'Nenhum resultado encontrado para essa pesquisa.';
                wrap.insertAdjacentElement('afterend', empty);
                const update = () => {
                    const term = input.value.trim().toLocaleLowerCase('pt-BR');
                    let shown = 0;
                    rows.forEach(row => {
                        const match = row.innerText.toLocaleLowerCase('pt-BR').includes(term);
                        row.hidden = !match;
                        if (match) shown++;
                    });
                    count.textContent = `${shown} de ${rows.length} registro${rows.length===1?'':'s'}`;
                    empty.style.display = shown ? 'none' : 'block';
                    wrap.style.display = shown ? '' : 'none';
                };
                input.addEventListener('input', update);
                update();
                moduleInputs.push(input);
            });

            const globalSearch = document.getElementById('globalSearch');
            if (globalSearch) {
                if (!moduleInputs.length) {
                    globalSearch.disabled = true;
                    globalSearch.placeholder = 'Sem registros pesquisáveis nesta tela';
                } else {
                    globalSearch.addEventListener('input', () => {
                        const val = globalSearch.value;
                        moduleInputs.forEach(inp => {
                            inp.value = val;
                            inp.dispatchEvent(new Event('input'));
                        });
                    });
                }
            }

            // Seleção em lote (checkboxes de baixa múltipla em A pagar / A receber)
            const loteBar = document.getElementById('loteBar');
            const chkTodos = document.getElementById('chkLoteTodos');
            const itemsLote = Array.from(document.querySelectorAll('.chk-lote-item'));
            if (loteBar && itemsLote.length) {
                const qtdEl = document.getElementById('loteQtd');
                const totEl = document.getElementById('loteTotal');
                const hiddenWrap = document.getElementById('loteHiddenIds');
                const resumoModal = document.getElementById('loteModalResumo');
                const limparBtn = document.getElementById('loteLimpar');

                const fmtBRL = n => n.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

                const refreshLote = () => {
                    const marcados = itemsLote.filter(c => c.checked);
                    let soma = 0;
                    if (hiddenWrap) hiddenWrap.innerHTML = '';
                    marcados.forEach(c => {
                        soma += parseFloat(c.dataset.saldo || '0') || 0;
                        if (hiddenWrap) {
                            const inp = document.createElement('input');
                            inp.type = 'hidden';
                            inp.name = 'ids[]';
                            inp.value = c.value;
                            hiddenWrap.appendChild(inp);
                        }
                    });
                    if (qtdEl) qtdEl.textContent = String(marcados.length);
                    if (totEl) totEl.textContent = fmtBRL(soma);
                    if (resumoModal) {
                        resumoModal.innerHTML = 'Você selecionou <strong>' + marcados.length + ' conta(s)</strong>, totalizando <strong>' + fmtBRL(soma) + '</strong>.';
                    }
                    loteBar.classList.toggle('d-none', marcados.length === 0);

                    if (chkTodos) {
                        const visiveis = itemsLote.filter(c => !c.closest('tr')?.hidden);
                        chkTodos.checked = visiveis.length > 0 && visiveis.every(c => c.checked);
                        chkTodos.indeterminate = visiveis.some(c => c.checked) && !chkTodos.checked;
                    }
                };

                chkTodos?.addEventListener('change', () => {
                    const marcar = chkTodos.checked;
                    itemsLote.forEach(c => {
                        if (!c.closest('tr')?.hidden) c.checked = marcar;
                    });
                    refreshLote();
                });

                itemsLote.forEach(c => c.addEventListener('change', refreshLote));
                limparBtn?.addEventListener('click', () => {
                    itemsLote.forEach(c => { c.checked = false; });
                    refreshLote();
                });
                moduleInputs.forEach(inp => inp.addEventListener('input', refreshLote));
                refreshLote();
            }
        })();
    </script>

    <script>
        (function() {
            const dias = document.getElementById('cpIntervaloDias');
            const parcelas = document.getElementById('cpParcelas');
            const venc = document.getElementById('cpVencimento');
            const valor = document.getElementById('cpValor');
            const preview = document.getElementById('cpPreview');
            const list = document.getElementById('cpPreviewList');
            const per = document.getElementById('cpPeriodicidade');
            const wrap = document.getElementById('cpIntervaloWrap');
            if (!parcelas || !venc || !preview || !list) return;

            function fmt(d) {
                const dd = String(d.getDate()).padStart(2, '0');
                const mm = String(d.getMonth() + 1).padStart(2, '0');
                const yy = d.getFullYear();
                return dd + '/' + mm + '/' + yy;
            }

            function money(n) {
                return n.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
            }

            function toggleIntervalo() {
                if (!wrap || !per) return;
                wrap.style.display = (per.value === 'personalizado') ? '' : 'none';
            }

            function updatePreview() {
                const qtd = Math.max(1, Math.min(120, parseInt(parcelas.value, 10) || 1));
                const dayVal = Math.max(1, Math.min(365, parseInt(dias && dias.value ? dias.value : '30', 10) || 30));
                const mensal = !per || per.value === 'mensal';
                const vencStr = venc.value;
                const total = parseFloat(valor && valor.value ? valor.value : 0) || 0;

                if (!vencStr || qtd < 2) {
                    preview.style.display = 'none';
                    return;
                }

                const cents = Math.round(total * 100);
                const base = Math.floor(cents / qtd);
                const resto = cents % qtd;

                let cur = new Date(vencStr + 'T12:00:00');
                const dayOfMonth = cur.getDate();
                list.innerHTML = '';
                for (let i = 0; i < qtd; i++) {
                    if (i > 0) {
                        if (mensal) {
                            cur = new Date(cur.getFullYear(), cur.getMonth() + 1, 1);
                            const last = new Date(cur.getFullYear(), cur.getMonth() + 1, 0).getDate();
                            cur.setDate(Math.min(dayOfMonth, last));
                        } else {
                            cur = new Date(cur.getTime());
                            cur.setDate(cur.getDate() + dayVal);
                        }
                    }
                    const v = (base + (i < resto ? 1 : 0)) / 100;
                    const chip = document.createElement('div');
                    chip.className = 'parcela-chip';
                    chip.innerHTML = '<strong>' + (i + 1) + 'ª parcela</strong><span>' + fmt(cur) + '</span><span>' + money(v) + '</span>';
                    list.appendChild(chip);
                }
                preview.style.display = '';
            }

            [parcelas, dias, venc, valor, per].forEach(function(el) {
                if (!el) return;
                el.addEventListener('input', updatePreview);
                el.addEventListener('change', function() { toggleIntervalo(); updatePreview(); });
            });
            toggleIntervalo();
            updatePreview();
        })();
    </script>

    <script>
        (function() {
            function productOptionsHtml() {
                const tpl = document.querySelector('#linhaProduto select.produto-select');
                if (tpl) return tpl.innerHTML;
                return '<option value="">Selecione...</option>';
            }
            document.addEventListener('click', function(e) {
                const add = e.target.closest('.btn-add-edit');
                if (add) {
                    const modal = add.closest('.modal');
                    const tbody = modal && modal.querySelector('.linhas-edit');
                    if (!tbody) return;
                    const tr = document.createElement('tr');
                    tr.innerHTML = '<td><select class="form-select produto-select" name="item_ref[]" required>' + productOptionsHtml() + '</select></td>' +
                        '<td><input class="form-control largura" type="text" inputmode="decimal" autocomplete="off" pattern="[0-9]*[.,]?[0-9]*" title="Use números, ex.: 2,5 ou 2.5" name="largura[]" placeholder="m (ex.: 2,5)"></td>' +
                        '<td><input class="form-control altura" type="text" inputmode="decimal" autocomplete="off" pattern="[0-9]*[.,]?[0-9]*" title="Use números, ex.: 2,5 ou 2.5" name="altura[]" placeholder="m (ex.: 2,5)"></td>' +
                        '<td><input class="form-control espessura" type="text" inputmode="decimal" autocomplete="off" pattern="[0-9]*[.,]?[0-9]*" title="Use números, ex.: 2,5 ou 2.5" name="espessura[]" placeholder="m (ex.: 2,5)"></td>' +
                        '<td><input class="form-control quantidade" type="number" min="0.01" step="0.01" name="quantidade[]" value="1" required></td>' +
                        '<td><button class="btn btn-outline-danger btn-sm removerLinha" type="button">×</button></td>';
                    tbody.appendChild(tr);
                }
                const rm = e.target.closest('.removerLinha');
                if (rm) {
                    const tbody = rm.closest('tbody');
                    if (tbody && tbody.querySelectorAll('tr').length > 1) rm.closest('tr').remove();
                }
            });
        })();
    </script>

</body>

</html>
