/**
 * custom_image_select.js
 *
 * BurgerEditor画像選択ダイアログのUI拡張（表示切替・ソート・件数変更）スクリプト
 *
 * @package    BcBurgerImageSelect
 * @subpackage webroot/js/admin
 * @author     HATTA <https://hattantoco.com>
 * @license    MIT License
 * @link       https://github.com/HATTANTOCO
 */
(() => {
    'use strict';

    const STORAGE_KEY = 'bge_img_select_opts';
    const LIMIT_OPTIONS = [10, 30, 50, 100];
    const state = Object.assign(
        { mode: 'tile', sort: 'fileId', dir: 'desc', limit: 10 },
        JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}')
    );

    const save = () => {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch (e) {}
    };

    const addParams = (rawUrl) => {
        if (typeof rawUrl !== 'string' || !rawUrl.includes('img_list')) return rawUrl;
        const u = new URL(rawUrl, location.origin);
        u.searchParams.set('sort', state.sort);
        u.searchParams.set('direction', state.dir);
        u.searchParams.set('limit', String(state.limit));
        return u.toString();
    };

    if (!window.__bgeImgHooked) {
        window.__bgeImgHooked = true;
        const origOpen = XMLHttpRequest.prototype.open;
        XMLHttpRequest.prototype.open = function (m, url) {
            if (typeof url === 'string' && url.includes('img_list')) {
                arguments[1] = addParams(url);
            }
            return origOpen.apply(this, arguments);
        };
        if (window.fetch) {
            const origFetch = window.fetch;
            window.fetch = function (input, init) {
                if (typeof input === 'string' && input.includes('img_list')) {
                    input = addParams(input);
                }
                return origFetch.call(this, input, init);
            };
        }
    }

    const triggerReload = (root) => {
        const scope = root.parentElement || root;
        const btn = scope.querySelector('[data-bge-class="UploadFileSearchButton"]');
        if (btn) {
            btn.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
        }
    };

    const renderLimitLinks = (dd) => {
        if (!dd) return;
        dd.innerHTML = LIMIT_OPTIONS.map((num) => {
            if (Number(state.limit) === num) {
                return `<span class="current" data-limit-val="${num}">${num}</span>`;
            }
            return `<span><a href="#" data-limit-val="${num}">${num}</a></span>`;
        }).join('｜');
    };

    const syncUI = (root) => {
        const area = root.querySelector('.image-select-area');
        const header = root.querySelector('.bge-img-list-header');
        if (!area) return;

        const isList = state.mode === 'list';
        area.classList.toggle('is-list-view', isList);
        if (header) header.hidden = !isList;

        // リスト表示時はヘッダーでソートするため、ツールバー側の並び順グループは非表示にする
        const sortGroup = root.querySelector('[data-sort-group]');
        if (sortGroup) sortGroup.hidden = isList;

        root.querySelectorAll('[data-view-mode]').forEach((b) => {
            b.classList.toggle('is-active', b.dataset.viewMode === state.mode);
        });

        const sortSel = root.querySelector('[data-sort-sel]');
        const dirBtn = root.querySelector('[data-dir-btn]');
        if (sortSel) sortSel.value = state.sort;
        if (dirBtn) dirBtn.textContent = state.dir === 'asc' ? '↑ 昇順' : '↓ 降順';

        const scope = root.parentElement || root;
        const limitDd = scope.querySelector('[data-bge-limit-dd]');
        renderLimitLinks(limitDd);

        if (header) {
            header.querySelectorAll('[data-sort-key]').forEach((col) => {
                col.classList.remove('is-asc', 'is-desc');
                if (col.dataset.sortKey === state.sort) {
                    col.classList.add(state.dir === 'asc' ? 'is-asc' : 'is-desc');
                }
            });
        }
    };

    const mountToolbar = (area) => {
        const parent = area.parentElement;
        if (!parent) return;

        // ツールバー・ヘッダー・一覧・ページネーションの4要素のみを横スクロールさせるためにラップ
        let root = area.closest('.bge-img-scroll-wrap');
        if (!root) {
            root = document.createElement('div');
            root.className = 'bge-img-scroll-wrap';
            parent.insertBefore(root, area);

            const paginationEl = area.nextElementSibling;
            root.appendChild(area);
            if (paginationEl) {
                root.appendChild(paginationEl);
            }
        }

        const wrapParent = root.parentElement || parent;
        let bar = root.querySelector('.bge-img-toolbar');
        let header = root.querySelector('.bge-img-list-header');
        let limitNav = wrapParent.querySelector('[data-bge-limit-nav]');

        if (!bar) {
            bar = document.createElement('div');
            bar.className = 'bge-img-toolbar';
            bar.innerHTML = `
                <div class="bge-img-toolbar__group">
                    <span>表示:</span>
                    <button type="button" class="bca-btn bge-img-view-btn" data-bca-btn-size="sm" data-view-mode="tile">タイル</button>
                    <button type="button" class="bca-btn bge-img-view-btn" data-bca-btn-size="sm" data-view-mode="list">リスト</button>
                </div>
                <div class="bge-img-toolbar__group" data-sort-group>
                    <label>並び順:
                        <span class="bca-select">
                            <select class="bca-select__select" data-sort-sel>
                                <option value="fileId">ID</option>
                                <option value="name">名称</option>
                                <option value="filetime">更新日時</option>
                                <option value="size">サイズ</option>
                            </select>
                        </span>
                    </label>
                    <button type="button" class="bca-btn" data-bca-btn-size="sm" data-dir-btn>↓ 降順</button>
                </div>
            `;
            root.insertBefore(bar, area);
        }

        if (!header) {
            header = document.createElement('div');
            header.className = 'bge-img-list-header';
            header.hidden = true;
            header.innerHTML = `
                <div class="is-thumb">画像</div>
                <div data-sort-key="fileId">ID</div>
                <div data-sort-key="name">名称</div>
                <div data-sort-key="filetime">更新日時</div>
                <div data-sort-key="size">サイズ</div>
            `;
            root.insertBefore(header, area);
        }

        if (!limitNav) {
            limitNav = document.createElement('dl');
            limitNav.className = 'list-num bca-list-num';
            limitNav.setAttribute('data-bge-limit-nav', '');
            limitNav.innerHTML = `
                <dt class="bca-list-num__title">表示件数</dt>
                <dd class="bca-list-num__data" data-bge-limit-dd></dd>
            `;
            wrapParent.insertBefore(limitNav, root.nextSibling);
        }

        if (!bar._bgeBound) {
            bar._bgeBound = true;

            bar.addEventListener('click', (e) => {
                const viewBtn = e.target.closest('[data-view-mode]');
                if (viewBtn) {
                    e.preventDefault();
                    state.mode = viewBtn.dataset.viewMode;
                    save();
                    syncUI(root);
                    return;
                }
                if (e.target.closest('[data-dir-btn]')) {
                    e.preventDefault();
                    state.dir = state.dir === 'asc' ? 'desc' : 'asc';
                    save();
                    syncUI(root);
                    triggerReload(root);
                }
            });

            bar.addEventListener('change', (e) => {
                if (e.target.matches('[data-sort-sel]')) {
                    state.sort = e.target.value;
                    save();
                    syncUI(root);
                    triggerReload(root);
                }
            });
        }

        if (!header._bgeBound) {
            header._bgeBound = true;

            header.addEventListener('click', (e) => {
                const col = e.target.closest('[data-sort-key]');
                if (!col) return;
                const key = col.dataset.sortKey;
                state.dir = (state.sort === key && state.dir === 'desc') ? 'asc' : 'desc';
                state.sort = key;
                save();
                syncUI(root);
                triggerReload(root);
            });
        }

        if (!limitNav._bgeBound) {
            limitNav._bgeBound = true;

            limitNav.addEventListener('click', (e) => {
                const link = e.target.closest('a[data-limit-val]');
                if (!link) return;
                e.preventDefault();
                state.limit = Number(link.dataset.limitVal) || 10;
                save();
                syncUI(root);
                triggerReload(root);
            });
        }

        syncUI(root);
    };

    const start = () => {
        const scan = () => {
            document.querySelectorAll('.image-select-area').forEach(mountToolbar);
        };
        scan();
        const observer = new MutationObserver(() => {
            observer.disconnect();
            scan();
            observer.observe(document.body, { childList: true, subtree: true });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
