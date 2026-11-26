(function () {
  'use strict';

  function el(tag, attrs, children) {
    var node = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        if (k === 'className') {
          node.className = attrs[k];
        } else if (k === 'textContent') {
          node.textContent = attrs[k];
        } else if (k === 'value') {
          node.value = attrs[k];
        } else if (k === 'checked') {
          node.checked = Boolean(attrs[k]);
        } else if (k === 'disabled') {
          node.disabled = Boolean(attrs[k]);
        } else if (k === 'dataset' && typeof attrs[k] === 'object') {
          Object.keys(attrs[k]).forEach(function (dk) {
            node.dataset[dk] = attrs[k][dk];
          });
        } else if (k.indexOf('on') === 0 && typeof attrs[k] === 'function') {
          node.addEventListener(k.slice(2).toLowerCase(), attrs[k]);
        } else if (attrs[k] !== null && attrs[k] !== undefined) {
          node.setAttribute(k, String(attrs[k]));
        }
      });
    }
    if (Array.isArray(children)) {
      children.forEach(function (c) {
        if (typeof c === 'string') {
          node.appendChild(document.createTextNode(c));
        } else if (c) {
          node.appendChild(c);
        }
      });
    }
    return node;
  }

  function genId(prefix) {
    return (prefix || 'npb') + '_' + Math.random().toString(36).slice(2, 9);
  }

  function cloneJson(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function init() {
    var bootEl = document.getElementById('npb-bootstrap-data');
    if (!bootEl) {
      return;
    }

    var boot = JSON.parse(bootEl.textContent || '{}');
    var i18n = boot.i18n || {};
    var toastTimer = null;

    function t(key, fallback) {
      var str = Object.prototype.hasOwnProperty.call(i18n, key) ? i18n[key] : (fallback !== undefined ? fallback : key);
      for (var i = 2; i < arguments.length; i++) {
        str = str.split('{' + (i - 2) + '}').join(String(arguments[i]));
      }
      return str;
    }

    function widgetTitle(w) {
      return w ? t('widget_' + w.type, w.title || w.type) : '';
    }

    function showToast(msg) {
      var toast = document.getElementById('npb-toast');
      if (!toast) {
        return;
      }
      toast.textContent = msg;
      toast.classList.remove('npb-hidden');
      if (toastTimer) {
        window.clearTimeout(toastTimer);
      }
      toastTimer = window.setTimeout(function () {
        toast.classList.add('npb-hidden');
      }, 3000);
    }

    // Light-dismiss fallback for browsers without closedby="any" (modern-web-guidance: light-dismiss-a-dialog)
    if (!('closedBy' in HTMLDialogElement.prototype)) {
      var outside = function (e, dialog) {
        var r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      document.querySelectorAll('dialog[closedby="any"]').forEach(function (dialog) {
        var pressedOutside = false;
        dialog.addEventListener('pointerdown', function (e) {
          pressedOutside = outside(e, dialog);
        });
        dialog.addEventListener('pointerup', function (e) {
          if (pressedOutside && outside(e, dialog)) {
            dialog.close();
          }
        });
      });
    }

    document.querySelectorAll('[data-close-dialog]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dlg = document.getElementById(btn.getAttribute('data-close-dialog'));
        if (dlg && typeof dlg.close === 'function') {
          dlg.close();
        }
      });
    });

    function confirmModal(message, okLabel) {
      return new Promise(function (resolve) {
        var dlg = document.getElementById('npb-confirm-dialog');
        var msgEl = document.getElementById('npb-confirm-message');
        var okBtn = document.getElementById('npb-confirm-ok');
        if (!dlg || !msgEl || !okBtn) {
          resolve(false);
          return;
        }
        msgEl.textContent = message;
        okBtn.textContent = okLabel || t('confirm', 'Confirm');
        var onClose = function () {
          var rv = dlg.returnValue;
          dlg.returnValue = '';
          dlg.removeEventListener('close', onClose);
          resolve(rv === 'confirm');
        };
        dlg.addEventListener('close', onClose);
        dlg.showModal();
      });
    }

    function apiPost(method, params) {
      var fd = new FormData();
      fd.append('securityToken', boot.securityToken || '');
      if (params instanceof FormData) {
        params.forEach(function (val, key) {
          fd.append(key, val);
        });
      } else if (params) {
        Object.keys(params).forEach(function (k) {
          if (params[k] !== undefined && params[k] !== null) {
            fd.append(k, String(params[k]));
          }
        });
      }
      var sep = boot.ajaxUrl.indexOf('?') === -1 ? '?' : '&';
      return fetch(boot.ajaxUrl + sep + 'method=' + encodeURIComponent(method), {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd,
      }).then(function (res) {
        return res.text().then(function (raw) {
          var data = null;
          if (raw) {
            try {
              data = JSON.parse(raw);
            } catch (e) {
              throw new Error(t('invalid_json_response', 'HTTP {0}: Invalid JSON response', res.status));
            }
          }
          if (!data) {
            throw new Error(t('empty_response', 'HTTP {0}: Empty response from server', res.status));
          }
          return data;
        });
      }).then(function (data) {
        if (data && data.error === 'logged_out' && data.redirect) {
          window.location.href = data.redirect;
          throw new Error(t('session_expired', 'Session expired'));
        }
        if (!data || data.ok === false) {
          throw new Error((data && data.error) || t('request_failed', 'Request failed'));
        }
        return data;
      });
    }

    // Shared Media Picker Dialog
    function openMediaPicker(onSelect) {
      var dlg = document.getElementById('npb-media-dialog');
      var body = document.getElementById('npb-media-dialog-body');
      if (!dlg || !body) {
        return;
      }

      var fileInput = el('input', { type: 'file', accept: '.jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif' });
      var uploadBtn = el('button', { type: 'button', className: 'npb-btn npb-btn-primary', textContent: t('upload_image', 'Upload Image') });
      var grid = el('div', { className: 'npb-media-grid' }, [el('p', { textContent: t('loading_images', 'Loading images...') })]);

      function refreshMedia() {
        apiPost('listMedia', {}).then(function (res) {
          var cards = (res.items || []).map(function (item) {
            return el('div', {
              className: 'npb-media-card',
              onclick: function () {
                onSelect(item.url);
                dlg.close();
              },
            }, [
              el('img', { src: boot.catalogBaseUrl + item.url, alt: item.filename, loading: 'lazy' }),
              el('span', { textContent: item.filename }),
            ]);
          });
          if (cards.length === 0) {
            grid.replaceChildren(el('p', { className: 'npb-muted', textContent: t('no_images', 'No images uploaded yet in images/pagebuilder/.') }));
          } else {
            grid.replaceChildren.apply(grid, cards);
          }
        }).catch(function (err) {
          grid.replaceChildren(el('p', { textContent: err.message }));
        });
      }

      uploadBtn.addEventListener('click', function () {
        if (!fileInput.files || !fileInput.files[0]) {
          showToast(t('choose_image_first', 'Choose an image file first.'));
          return;
        }
        var fd = new FormData();
        fd.append('image', fileInput.files[0]);
        uploadBtn.disabled = true;
        apiPost('uploadMedia', fd).then(function (res) {
          showToast(t('image_uploaded', 'Image uploaded: {0}', res.item.filename));
          fileInput.value = '';
          refreshMedia();
        }).catch(function (err) {
          showToast(err.message);
        }).finally(function () {
          uploadBtn.disabled = false;
        });
      });

      body.replaceChildren(
        el('div', { className: 'npb-row-2' }, [fileInput, uploadBtn]),
        grid
      );
      dlg.showModal();
      refreshMedia();
    }

    // ==========================
    // DASHBOARD MODE
    // ==========================
    if (boot.mode === 'dashboard') {
      var layouts = boot.layouts || [];
      var templates = boot.templates || [];

      document.querySelectorAll('[data-dash-tab]').forEach(function (tabBtn) {
        tabBtn.addEventListener('click', function () {
          var target = tabBtn.getAttribute('data-dash-tab');
          document.querySelectorAll('[data-dash-tab]').forEach(function (b) {
            b.classList.toggle('is-active', b === tabBtn);
          });
          ['zones', 'landings', 'templates'].forEach(function (name) {
            var pane = document.getElementById('npb-dash-' + name);
            if (pane) {
              pane.classList.toggle('npb-hidden', name !== target);
            }
          });
        });
      });

      function editUrl(layoutId) {
        var sep = boot.dashboardUrl.indexOf('?') === -1 ? '?' : '&';
        return boot.dashboardUrl + sep + 'action=edit&layout_id=' + layoutId;
      }

      function renderDashboardTables() {
        var zonesPane = document.getElementById('npb-dash-zones');
        var landingsPane = document.getElementById('npb-dash-landings');
        var templatesPane = document.getElementById('npb-dash-templates');

        function buildLayoutTable(type) {
          var filtered = layouts.filter(function (l) { return l.layout_type === type; });
          if (filtered.length === 0) {
            return el('p', { className: 'npb-muted', textContent: t(type === 'landing' ? 'no_landings_yet' : 'no_zones_yet', 'No layouts created yet.') });
          }

          var tbody = el('tbody', {}, filtered.map(function (item) {
            var keyCell = type === 'landing'
              ? el('td', {}, [
                  el('code', { textContent: item.slug }),
                  el('div', {}, [
                    el('a', {
                      href: boot.catalogBaseUrl + 'index.php?main_page=pb_page&slug=' + encodeURIComponent(item.slug),
                      target: '_blank',
                      rel: 'noopener noreferrer',
                      className: 'npb-muted',
                      textContent: t('open_storefront', 'Open storefront page'),
                    }),
                  ]),
                ])
              : el('td', {}, [el('code', { textContent: item.layout_key })]);

            var statusBadge = el('span', {
              className: 'npb-badge ' + (item.status ? 'npb-badge-ok' : 'npb-badge-off'),
              textContent: item.status ? t('status_active', 'Active') : t('status_disabled', 'Disabled'),
            });

            var actions = el('td', {}, [
              el('div', { className: 'npb-table-actions' }, [
                el('a', { href: editUrl(item.layout_id), className: 'npb-btn npb-btn-xs npb-btn-primary', textContent: t('edit_visual', 'Edit Visual') }),
                el('button', {
                  type: 'button',
                  className: 'npb-btn npb-btn-xs',
                  textContent: item.status ? t('disable', 'Disable') : t('enable', 'Enable'),
                  onclick: function () {
                    apiPost('toggleLayout', { layout_id: item.layout_id }).then(function (r) {
                      item.status = r.status;
                      renderDashboardTables();
                      showToast(t('status_updated', 'Status updated.'));
                    }).catch(function (e) { showToast(e.message); });
                  },
                }),
                el('button', {
                  type: 'button',
                  className: 'npb-btn npb-btn-xs',
                  textContent: t('duplicate', 'Duplicate'),
                  onclick: function () {
                    apiPost('duplicateLayout', { layout_id: item.layout_id }).then(function (r) {
                      layouts.push(r.layout);
                      renderDashboardTables();
                      showToast(t('layout_duplicated', 'Layout duplicated.'));
                    }).catch(function (e) { showToast(e.message); });
                  },
                }),
                el('button', {
                  type: 'button',
                  className: 'npb-btn npb-btn-xs npb-btn-danger',
                  textContent: t('delete', 'Delete'),
                  onclick: function () {
                    confirmModal(t('confirm_delete_layout', 'Delete layout "{0}"? This removes all language versions.', item.title), t('delete', 'Delete')).then(function (ok) {
                      if (!ok) {
                        return;
                      }
                      apiPost('deleteLayout', { layout_id: item.layout_id }).then(function () {
                        layouts = layouts.filter(function (x) { return x.layout_id !== item.layout_id; });
                        renderDashboardTables();
                        showToast(t('layout_deleted', 'Layout deleted.'));
                      }).catch(function (e) { showToast(e.message); });
                    });
                  },
                }),
              ]),
            ]);

            return el('tr', {}, [
              el('td', {}, [el('strong', { textContent: item.title })]),
              keyCell,
              el('td', { textContent: item.template_key || t('all_templates', 'All templates') }),
              el('td', {}, [statusBadge]),
              actions,
            ]);
          }));

          return el('table', { className: 'npb-table' }, [
            el('thead', {}, [
              el('tr', {}, [
                el('th', { textContent: t('col_title', 'Title') }),
                el('th', { textContent: type === 'landing' ? t('col_slug_url', 'Slug / URL') : t('col_zone_key', 'Zone Key') }),
                el('th', { textContent: t('col_template_scope', 'Template Scope') }),
                el('th', { textContent: t('col_status', 'Status') }),
                el('th', { textContent: t('col_actions', 'Actions') }),
              ]),
            ]),
            tbody,
          ]);
        }

        if (zonesPane) {
          zonesPane.replaceChildren(buildLayoutTable('zone'));
        }
        if (landingsPane) {
          landingsPane.replaceChildren(buildLayoutTable('landing'));
        }
        if (templatesPane) {
          var tbody = el('tbody', {}, templates.map(function (tpl) {
            return el('tr', {}, [
              el('td', {}, [el('strong', { textContent: tpl.name })]),
              el('td', { textContent: tpl.scope }),
              el('td', { textContent: tpl.category }),
              el('td', { textContent: tpl.source_plugin }),
              el('td', { textContent: tpl.is_global ? t('global_linked', 'Global Linked') : t('reusable_copy', 'Reusable Copy') }),
              el('td', {}, [
                el('button', {
                  type: 'button',
                  className: 'npb-btn npb-btn-xs npb-btn-danger',
                  textContent: t('delete', 'Delete'),
                  onclick: function () {
                    confirmModal(t('confirm_delete_template', 'Delete template "{0}"?', tpl.name), t('delete', 'Delete')).then(function (ok) {
                      if (!ok) {
                        return;
                      }
                      apiPost('deleteTemplate', { template_id: tpl.template_id }).then(function () {
                        templates = templates.filter(function (x) { return x.template_id !== tpl.template_id; });
                        renderDashboardTables();
                        showToast(t('template_deleted', 'Template deleted.'));
                      }).catch(function (e) { showToast(e.message); });
                    });
                  },
                }),
              ]),
            ]);
          }));
          templatesPane.replaceChildren(
            templates.length === 0
              ? el('p', { className: 'npb-muted', textContent: t('no_templates_yet', 'No saved templates yet.') })
              : el('table', { className: 'npb-table' }, [
                  el('thead', {}, [
                    el('tr', {}, [
                      el('th', { textContent: t('col_name', 'Name') }),
                      el('th', { textContent: t('col_scope', 'Scope') }),
                      el('th', { textContent: t('col_category', 'Category') }),
                      el('th', { textContent: t('col_plugin', 'Plugin') }),
                      el('th', { textContent: t('col_type', 'Type') }),
                      el('th', { textContent: t('col_actions', 'Actions') }),
                    ]),
                  ]),
                  tbody,
                ])
          );
        }
      }

      function openCreateDialog(type) {
        var dlg = document.getElementById('npb-layout-dialog');
        var body = document.getElementById('npb-layout-dialog-body');
        var titleEl = document.getElementById('npb-layout-dialog-title');
        if (!dlg || !body) {
          return;
        }
        titleEl.textContent = type === 'landing' ? t('create_landing_title', 'Create Landing Page') : t('create_zone_title', 'Create Zone Layout');

        var titleInput = el('input', { type: 'text', placeholder: type === 'landing' ? t('ph_landing_title', 'Black Friday Sale') : t('ph_zone_title', 'Home Main Zone') });
        var keyInput = el('input', { type: 'text', placeholder: type === 'landing' ? 'black-friday' : 'home_main' });
        var tplSelect = el('select', {}, [el('option', { value: '', textContent: t('all_templates_global', 'All templates (Global)') })].concat(
          (boot.installedTemplates || []).map(function (tpl) {
            return el('option', { value: tpl.key, textContent: tpl.name + ' (' + tpl.key + ')' });
          })
        ));
        var starterSelect = el('select', {}, [el('option', { value: '0', textContent: t('blank_layout', 'Blank layout') })].concat(
          templates.filter(function (tpl) { return tpl.scope === 'page'; }).map(function (tpl) {
            return el('option', { value: String(tpl.template_id), textContent: tpl.name });
          })
        ));

        var saveBtn = el('button', {
          type: 'button',
          className: 'npb-btn npb-btn-primary',
          textContent: t('create_and_edit', 'Create & Edit'),
          onclick: function () {
            var payload = {
              layout_type: type,
              title: titleInput.value.trim(),
              template_key: tplSelect.value,
              starter_template_id: starterSelect.value,
              status: 1,
            };
            if (type === 'landing') {
              payload.slug = keyInput.value.trim();
            } else {
              payload.layout_key = keyInput.value.trim();
            }
            apiPost('createLayout', payload).then(function (res) {
              dlg.close();
              window.location.href = editUrl(res.layout.layout_id);
            }).catch(function (e) { showToast(e.message); });
          },
        });

        body.replaceChildren(
          el('div', { className: 'npb-field' }, [el('label', { textContent: t('col_title', 'Title') }), titleInput]),
          el('div', { className: 'npb-field' }, [el('label', { textContent: type === 'landing' ? t('label_slug', 'URL Slug (a-z, 0-9, -)') : t('label_zone_key', 'Zone Key (e.g. home_main, footer_top, category:12)') }), keyInput]),
          el('div', { className: 'npb-field' }, [el('label', { textContent: t('target_template', 'Target Template') }), tplSelect]),
          el('div', { className: 'npb-field' }, [el('label', { textContent: t('starter_template', 'Starter Template') }), starterSelect]),
          el('div', { className: 'npb-dialog-footer' }, [saveBtn])
        );
        dlg.showModal();
      }

      document.getElementById('npb-btn-new-zone').addEventListener('click', function () {
        openCreateDialog('zone');
      });
      document.getElementById('npb-btn-new-landing').addEventListener('click', function () {
        openCreateDialog('landing');
      });
      document.getElementById('npb-btn-import-json').addEventListener('click', function () {
        var dlg = document.getElementById('npb-layout-dialog');
        var body = document.getElementById('npb-layout-dialog-body');
        document.getElementById('npb-layout-dialog-title').textContent = t('import_json_title', 'Import Template JSON');
        var nameInput = el('input', { type: 'text', placeholder: t('template_name', 'Template Name') });
        var scopeSelect = el('select', {}, [
          el('option', { value: 'section', textContent: t('scope_section', 'Section') }),
          el('option', { value: 'page', textContent: t('scope_page', 'Full Page') }),
        ]);
        var jsonInput = el('textarea', { rows: 8, placeholder: '{"version":1,"nodes":[...]}' });
        var btn = el('button', {
          type: 'button',
          className: 'npb-btn npb-btn-primary',
          textContent: t('import_to_library', 'Import to Library'),
          onclick: function () {
            apiPost('saveTemplate', {
              name: nameInput.value.trim(),
              scope: scopeSelect.value,
              category: 'imported',
              npb_tree_json: jsonInput.value,
            }).then(function (r) {
              templates.push(r.template);
              renderDashboardTables();
              dlg.close();
              showToast(t('template_imported', 'Template imported.'));
            }).catch(function (e) { showToast(e.message); });
          },
        });
        body.replaceChildren(
          el('div', { className: 'npb-field' }, [el('label', { textContent: t('template_name', 'Template Name') }), nameInput]),
          el('div', { className: 'npb-field' }, [el('label', { textContent: t('col_scope', 'Scope') }), scopeSelect]),
          el('div', { className: 'npb-field' }, [el('label', { textContent: t('json_tree', 'JSON Tree') }), jsonInput]),
          el('div', { className: 'npb-dialog-footer' }, [btn])
        );
        dlg.showModal();
      });

      renderDashboardTables();
      return;
    }

    // ==========================
    // VISUAL 3-PANEL EDITOR MODE
    // ==========================
    var layout = boot.layout;
    var widgets = boot.widgets || [];
    var widgetMap = {};
    widgets.forEach(function (w) { widgetMap[w.type] = w; });

    var activeLangId = boot.activeLanguageId || boot.defaultLanguageId || 1;
    var content = boot.content || { layout_id: layout.layout_id, language_id: activeLangId, tree: { version: 1, nodes: [] }, meta_title: '', meta_description: '' };
    var tree = content.tree && Array.isArray(content.tree.nodes) ? content.tree : { version: 1, nodes: [] };
    var selectedId = null;
    var inspectorTab = 'content';
    var styleBreakpoint = 'desktop';
    var dirty = false;
    var undoStack = [];
    var redoStack = [];
    var dragPayload = null;
    var globalTemplatesCache = (boot.templates || []).filter(function (t) { return t.is_global; });

    var canvasRoot = document.getElementById('npb-canvas-root');
    var palettePane = document.getElementById('npb-palette-pane');
    var inspectorPane = document.getElementById('npb-inspector-pane');
    var langSelect = document.getElementById('npb-lang-select');
    var saveStatusEl = document.getElementById('npb-save-status');
    var undoBtn = document.getElementById('npb-undo-btn');
    var redoBtn = document.getElementById('npb-redo-btn');

    function setDirty(flag) {
      dirty = flag;
      if (saveStatusEl) {
        saveStatusEl.textContent = flag ? t('unsaved', 'Unsaved*') : t('saved', 'Saved');
      }
    }

    function pushHistory() {
      undoStack.push(cloneJson(tree));
      if (undoStack.length > 40) {
        undoStack.shift();
      }
      redoStack = [];
      updateHistoryButtons();
      setDirty(true);
    }

    function updateHistoryButtons() {
      undoBtn.disabled = undoStack.length === 0;
      redoBtn.disabled = redoStack.length === 0;
    }

    undoBtn.addEventListener('click', function () {
      if (undoStack.length === 0) {
        return;
      }
      redoStack.push(cloneJson(tree));
      tree = undoStack.pop();
      updateHistoryButtons();
      setDirty(true);
      renderCanvas();
      renderInspector();
    });

    redoBtn.addEventListener('click', function () {
      if (redoStack.length === 0) {
        return;
      }
      undoStack.push(cloneJson(tree));
      tree = redoStack.pop();
      updateHistoryButtons();
      setDirty(true);
      renderCanvas();
      renderInspector();
    });

    // Populate Language Selector
    (boot.languages || []).forEach(function (lang) {
      var opt = el('option', { value: String(lang.id), textContent: lang.name + ' (' + lang.code + ')' });
      if (lang.id === activeLangId) {
        opt.selected = true;
      }
      langSelect.appendChild(opt);
    });
    langSelect.addEventListener('change', function () {
      var nextLang = parseInt(langSelect.value, 10);
      var proceed = dirty
        ? confirmModal(t('confirm_switch_lang', 'Discard unsaved edits before switching language?'), t('switch', 'Switch'))
        : Promise.resolve(true);
      proceed.then(function (ok) {
        if (!ok) {
          langSelect.value = String(activeLangId);
          return;
        }
        apiPost('getLayout', { layout_id: layout.layout_id, language_id: nextLang }).then(function (r) {
          activeLangId = nextLang;
          content = r.content;
          tree = content.tree && Array.isArray(content.tree.nodes) ? content.tree : { version: 1, nodes: [] };
          selectedId = null;
          undoStack = [];
          redoStack = [];
          updateHistoryButtons();
          setDirty(false);
          renderCanvas();
          renderInspector();
        }).catch(function (e) { showToast(e.message); });
      });
    });

    // Device Preview Switcher
    document.querySelectorAll('[data-device]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dev = btn.getAttribute('data-device');
        document.querySelectorAll('[data-device]').forEach(function (b) {
          b.classList.toggle('is-active', b === btn);
        });
        var vp = document.getElementById('npb-canvas-viewport');
        vp.className = 'npb-viewport npb-viewport-' + dev;
      });
    });

    // Sidebar Tabs
    function switchSidebarTab(tab) {
      document.getElementById('npb-tab-palette').classList.toggle('is-active', tab === 'palette');
      document.getElementById('npb-tab-inspector').classList.toggle('is-active', tab === 'inspector');
      palettePane.classList.toggle('npb-hidden', tab !== 'palette');
      inspectorPane.classList.toggle('npb-hidden', tab !== 'inspector');
    }
    document.getElementById('npb-tab-palette').addEventListener('click', function () { switchSidebarTab('palette'); });
    document.getElementById('npb-tab-inspector').addEventListener('click', function () { switchSidebarTab('inspector'); });

    // Tree Search & Manipulation Helpers
    function findNodeContext(id, list, parent) {
      list = list || tree.nodes;
      for (var i = 0; i < list.length; i++) {
        if (list[i].id === id) {
          return { node: list[i], list: list, index: i, parent: parent || null };
        }
        if (list[i].node_type === 'container' && Array.isArray(list[i].children)) {
          var found = findNodeContext(id, list[i].children, list[i]);
          if (found) {
            return found;
          }
        }
      }
      return null;
    }

    function isDescendant(possibleParent, ancestorId) {
      if (!possibleParent) {
        return false;
      }
      if (possibleParent.id === ancestorId) {
        return true;
      }
      if (Array.isArray(possibleParent.children)) {
        return possibleParent.children.some(function (c) { return isDescendant(c, ancestorId); });
      }
      return false;
    }

    function regenerateIds(node) {
      var copy = cloneJson(node);
      copy.id = genId(copy.node_type === 'container' ? 'npb_c' : 'npb_w');
      if (Array.isArray(copy.children)) {
        copy.children = copy.children.map(regenerateIds);
      }
      return copy;
    }

    function makeContainerPreset(colsArray) {
      if (!colsArray || colsArray.length === 0) {
        return {
          id: genId('npb_c'),
          node_type: 'container',
          style: { layout: { width: 'container', direction: 'column', gap: '16px' } },
          children: [],
        };
      }
      return {
        id: genId('npb_sec'),
        node_type: 'container',
        style: { layout: { width: 'container', direction: 'row', wrap: 'wrap', gap: '24px' } },
        children: colsArray.map(function (colSpan) {
          return {
            id: genId('npb_col'),
            node_type: 'container',
            style: { layout: { col_xs: 12, col_lg: colSpan, direction: 'column', gap: '12px' } },
            children: [],
          };
        }),
      };
    }

    function makeWidgetNode(widgetType) {
      var def = widgetMap[widgetType] || { defaults: {} };
      return {
        id: genId('npb_w'),
        node_type: 'widget',
        widget_type: widgetType,
        variant: 'default',
        settings: cloneJson(def.defaults || {}),
        style: {},
      };
    }

    function insertNodeIntoSelectedOrRoot(newNode, targetContainerId, insertIndex) {
      pushHistory();
      if (targetContainerId) {
        var ctx = findNodeContext(targetContainerId);
        if (ctx && ctx.node.node_type === 'container') {
          ctx.node.children = ctx.node.children || [];
          if (typeof insertIndex === 'number') {
            ctx.node.children.splice(insertIndex, 0, newNode);
          } else {
            ctx.node.children.push(newNode);
          }
          selectedId = newNode.id;
          renderCanvas();
          renderInspector();
          switchSidebarTab('inspector');
          return;
        }
      }

      if (selectedId) {
        var selCtx = findNodeContext(selectedId);
        if (selCtx && selCtx.node.node_type === 'container') {
          selCtx.node.children = selCtx.node.children || [];
          selCtx.node.children.push(newNode);
          selectedId = newNode.id;
          renderCanvas();
          renderInspector();
          switchSidebarTab('inspector');
          return;
        }
        if (selCtx && selCtx.parent && selCtx.parent.node_type === 'container') {
          selCtx.list.splice(selCtx.index + 1, 0, newNode);
          selectedId = newNode.id;
          renderCanvas();
          renderInspector();
          switchSidebarTab('inspector');
          return;
        }
      }

      tree.nodes.push(newNode);
      selectedId = newNode.id;
      renderCanvas();
      renderInspector();
      switchSidebarTab('inspector');
    }

    // Build Palette
    function renderPalette() {
      var containerPresets = [
        { label: t('preset_1_col', '1 Column'), icon: '12', cols: [] },
        { label: t('preset_2_col_50', '2 Cols (50/50)'), icon: '6+6', cols: [6, 6] },
        { label: t('preset_2_col_4_8', '2 Cols (1/3 + 2/3)'), icon: '4+8', cols: [4, 8] },
        { label: t('preset_2_col_8_4', '2 Cols (2/3 + 1/3)'), icon: '8+4', cols: [8, 4] },
        { label: t('preset_3_col', '3 Columns'), icon: '4+4+4', cols: [4, 4, 4] },
        { label: t('preset_4_col', '4 Columns'), icon: '3x4', cols: [3, 3, 3, 3] },
      ];

      var containerItems = containerPresets.map(function (p) {
        var card = el('div', {
          className: 'npb-palette-item',
          draggable: 'true',
          onclick: function () { insertNodeIntoSelectedOrRoot(makeContainerPreset(p.cols)); },
        }, [
          el('span', { className: 'npb-palette-icon', textContent: p.icon }),
          el('span', { textContent: p.label }),
        ]);
        card.addEventListener('dragstart', function (e) {
          dragPayload = { kind: 'preset', cols: p.cols };
          e.dataTransfer.effectAllowed = 'copy';
          e.dataTransfer.setData('text/plain', 'preset');
        });
        return card;
      });

      var groups = { basic: [], media: [], ecommerce: [], marketing: [], advanced: [], theme: [] };
      widgets.forEach(function (w) {
        var cat = groups[w.category] ? w.category : 'theme';
        groups[cat].push(w);
      });

      var sections = [
        el('div', { className: 'npb-palette-group' }, [
          el('h3', { textContent: t('containers_grid', 'Containers / Grid') }),
          el('div', { className: 'npb-palette-grid' }, containerItems),
        ]),
      ];

      Object.keys(groups).forEach(function (cat) {
        if (groups[cat].length === 0) {
          return;
        }
        var items = groups[cat].map(function (w) {
          var card = el('div', {
            className: 'npb-palette-item',
            draggable: 'true',
            onclick: function () { insertNodeIntoSelectedOrRoot(makeWidgetNode(w.type)); },
          }, [
            el('span', { className: 'npb-palette-icon', textContent: w.icon || w.type.slice(0, 3).toUpperCase() }),
            el('span', { textContent: widgetTitle(w) }),
          ]);
          card.addEventListener('dragstart', function (e) {
            dragPayload = { kind: 'widget', widgetType: w.type };
            e.dataTransfer.effectAllowed = 'copy';
            e.dataTransfer.setData('text/plain', w.type);
          });
          return card;
        });
        sections.push(el('div', { className: 'npb-palette-group' }, [
          el('h3', { textContent: t('cat_' + cat, cat) }),
          el('div', { className: 'npb-palette-grid' }, items),
        ]));
      });

      palettePane.replaceChildren.apply(palettePane, sections);
    }

    // Build Canvas
    function summarizeWidget(node) {
      var s = node.settings || {};
      var box = el('div', { className: 'npb-widget-preview' });
      var lines = [];
      if (node.widget_type === 'heading') {
        lines.push((s.tag || 'h2').toUpperCase() + ': ' + (s.text || t('sum_empty', '(empty)')));
      } else if (node.widget_type === 'image') {
        lines.push(t('widget_image', 'Image') + ': ' + (s.src || t('sum_no_img', 'No image selected')));
        if (s.src) {
          box.appendChild(el('img', { src: boot.catalogBaseUrl + s.src, alt: s.alt || '' }));
        }
      } else if (node.widget_type === 'button') {
        lines.push('CTA [' + (s.style || 'primary') + ']: ' + (s.label || t('widget_button', 'Button')));
      } else if (node.widget_type === 'slider') {
        lines.push(t('sum_slides', 'Slider: {0} slide(s)', (s.slides || []).length));
      } else if (node.widget_type === 'product_grid') {
        lines.push(t('sum_products', 'Products ({0}, limit {1}, {2})', s.source || 'new', s.limit || 8, s.display_mode || 'grid'));
      } else if (node.widget_type === 'category_grid') {
        lines.push(t('sum_categories', 'Categories ({0}, limit {1})', s.source || 'top_level', s.limit || 8));
      } else if (node.widget_type === 'banner_countdown') {
        lines.push((s.title || 'Promo') + (s.end_datetime ? ' [' + t('sum_ends', 'Ends: {0}', s.end_datetime) + ']' : ''));
      } else if (node.widget_type === 'global_template') {
        lines.push(t('sum_global', 'Linked Global Section #{0}', s.template_id || t('sum_not_selected', 'not selected')));
      } else if (node.widget_type === 'text' || node.widget_type === 'html') {
        lines.push(t('sum_block', '{0} block', node.widget_type.toUpperCase()));
      } else {
        lines.push(node.widget_type + ' (' + (node.variant || 'default') + ')');
      }
      box.prepend(el('div', { textContent: lines.join(' | ') }));
      return box;
    }

    function renderNodeElement(node) {
      var isContainer = node.node_type === 'container';
      var isSelected = node.id === selectedId;
      var def = !isContainer ? widgetMap[node.widget_type] : null;
      var label = isContainer
        ? t('container', 'Container') + ((node.style && node.style.layout && node.style.layout.col_lg) ? ' (lg-' + node.style.layout.col_lg + ')' : '')
        : (def ? widgetTitle(def) : node.widget_type);

      var actions = el('div', { className: 'npb-node-actions' }, [
        el('button', {
          type: 'button',
          title: t('move_up', 'Move up'),
          textContent: '↑',
          onclick: function (e) {
            e.stopPropagation();
            var ctx = findNodeContext(node.id);
            if (ctx && ctx.index > 0) {
              pushHistory();
              ctx.list.splice(ctx.index - 1, 0, ctx.list.splice(ctx.index, 1)[0]);
              renderCanvas();
            }
          },
        }),
        el('button', {
          type: 'button',
          title: t('move_down', 'Move down'),
          textContent: '↓',
          onclick: function (e) {
            e.stopPropagation();
            var ctx = findNodeContext(node.id);
            if (ctx && ctx.index < ctx.list.length - 1) {
              pushHistory();
              ctx.list.splice(ctx.index + 1, 0, ctx.list.splice(ctx.index, 1)[0]);
              renderCanvas();
            }
          },
        }),
        el('button', {
          type: 'button',
          title: t('duplicate', 'Duplicate'),
          textContent: '+',
          onclick: function (e) {
            e.stopPropagation();
            var ctx = findNodeContext(node.id);
            if (ctx) {
              pushHistory();
              var dup = regenerateIds(ctx.node);
              ctx.list.splice(ctx.index + 1, 0, dup);
              selectedId = dup.id;
              renderCanvas();
              renderInspector();
            }
          },
        }),
        isContainer ? el('button', {
          type: 'button',
          title: t('save_container_tpl', 'Save container as reusable/global section'),
          textContent: 'Tpl',
          onclick: function (e) {
            e.stopPropagation();
            openSaveTemplateModal([cloneJson(node)], 'section');
          },
        }) : null,
        el('button', {
          type: 'button',
          title: t('delete', 'Delete'),
          textContent: '×',
          onclick: function (e) {
            e.stopPropagation();
            var ctx = findNodeContext(node.id);
            if (ctx) {
              pushHistory();
              ctx.list.splice(ctx.index, 1);
              if (selectedId === node.id) {
                selectedId = null;
              }
              renderCanvas();
              renderInspector();
            }
          },
        }),
      ]);

      var bar = el('div', { className: 'npb-node-bar', draggable: 'true' }, [
        el('span', { textContent: label }),
        actions,
      ]);
      bar.addEventListener('dragstart', function (e) {
        e.stopPropagation();
        dragPayload = { kind: 'move', nodeId: node.id };
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', node.id);
      });

      var wrapper = el('div', {
        className: 'npb-node ' + (isContainer ? 'npb-node-container' : 'npb-node-widget') + (isSelected ? ' is-selected' : ''),
        onclick: function (e) {
          e.stopPropagation();
          selectedId = node.id;
          renderCanvas();
          renderInspector();
          switchSidebarTab('inspector');
        },
      }, [bar]);

      if (node.style && node.style.background && node.style.background.color) {
        wrapper.style.backgroundColor = node.style.background.color;
      }

      // Drop target behavior
      wrapper.addEventListener('dragover', function (e) {
        if (!dragPayload) {
          return;
        }
        e.preventDefault();
        e.stopPropagation();
        wrapper.classList.add('is-drag-over');
      });
      wrapper.addEventListener('dragleave', function () {
        wrapper.classList.remove('is-drag-over');
      });
      wrapper.addEventListener('drop', function (e) {
        e.preventDefault();
        e.stopPropagation();
        wrapper.classList.remove('is-drag-over');
        handleDropOnNode(node, isContainer);
      });

      if (isContainer) {
        var dir = (node.style && node.style.layout && node.style.layout.direction === 'row') ? 'is-row' : 'is-col';
        var childWrap = el('div', { className: 'npb-node-children ' + dir });
        var children = node.children || [];
        if (children.length === 0) {
          childWrap.appendChild(el('div', { className: 'npb-muted', textContent: t('drop_hint', 'Drop elements here or select container & click palette') }));
        } else {
          children.forEach(function (child) {
            childWrap.appendChild(renderNodeElement(child));
          });
        }
        wrapper.appendChild(childWrap);
      } else {
        wrapper.appendChild(summarizeWidget(node));
      }

      return wrapper;
    }

    function handleDropOnNode(targetNode, intoContainer) {
      if (!dragPayload) {
        return;
      }
      var payload = dragPayload;
      dragPayload = null;

      if (payload.kind === 'move') {
        if (payload.nodeId === targetNode.id) {
          return;
        }
        var srcCtx = findNodeContext(payload.nodeId);
        var tgtCtx = findNodeContext(targetNode.id);
        if (!srcCtx || !tgtCtx) {
          return;
        }
        if (srcCtx.node.node_type === 'container' && isDescendant(targetNode, srcCtx.node.id)) {
          showToast(t('cannot_self_nest', 'Cannot move a container inside itself.'));
          return;
        }
        pushHistory();
        var moving = srcCtx.list.splice(srcCtx.index, 1)[0];
        if (intoContainer) {
          targetNode.children = targetNode.children || [];
          targetNode.children.push(moving);
        } else {
          var freshTgt = findNodeContext(targetNode.id);
          freshTgt.list.splice(freshTgt.index, 0, moving);
        }
        selectedId = moving.id;
        renderCanvas();
        renderInspector();
        return;
      }

      var created = payload.kind === 'preset'
        ? makeContainerPreset(payload.cols)
        : makeWidgetNode(payload.widgetType);
      if (intoContainer) {
        insertNodeIntoSelectedOrRoot(created, targetNode.id);
      } else {
        var ctx = findNodeContext(targetNode.id);
        if (ctx && ctx.parent) {
          insertNodeIntoSelectedOrRoot(created, ctx.parent.id, ctx.index);
        } else {
          pushHistory();
          var rootIdx = tree.nodes.findIndex(function (n) { return n.id === targetNode.id; });
          tree.nodes.splice(Math.max(0, rootIdx), 0, created);
          selectedId = created.id;
          renderCanvas();
          renderInspector();
        }
      }
    }

    canvasRoot.addEventListener('dragover', function (e) {
      if (dragPayload) {
        e.preventDefault();
      }
    });
    canvasRoot.addEventListener('drop', function (e) {
      e.preventDefault();
      if (!dragPayload) {
        return;
      }
      var payload = dragPayload;
      dragPayload = null;
      if (payload.kind === 'move') {
        var src = findNodeContext(payload.nodeId);
        if (src) {
          pushHistory();
          var moved = src.list.splice(src.index, 1)[0];
          tree.nodes.push(moved);
          selectedId = moved.id;
          renderCanvas();
          renderInspector();
        }
      } else {
        var created = payload.kind === 'preset' ? makeContainerPreset(payload.cols) : makeWidgetNode(payload.widgetType);
        pushHistory();
        tree.nodes.push(created);
        selectedId = created.id;
        renderCanvas();
        renderInspector();
      }
    });

    function renderCanvas() {
      if (!tree.nodes || tree.nodes.length === 0) {
        canvasRoot.replaceChildren(
          el('div', { className: 'npb-empty-canvas' }, [
            el('p', { textContent: t('empty_canvas', 'Canvas is empty. Click or drag a Container or Widget from the left Elements panel.') }),
          ])
        );
        return;
      }
      canvasRoot.replaceChildren.apply(canvasRoot, tree.nodes.map(renderNodeElement));
    }

    // Build Inspector
    function getPath(obj, path, fallback) {
      var cur = obj;
      for (var i = 0; i < path.length; i++) {
        if (!cur || typeof cur !== 'object') {
          return fallback;
        }
        cur = cur[path[i]];
      }
      return cur !== undefined && cur !== null ? cur : fallback;
    }

    function setPath(obj, path, value) {
      var cur = obj;
      for (var i = 0; i < path.length - 1; i++) {
        if (!cur[path[i]] || typeof cur[path[i]] !== 'object') {
          cur[path[i]] = {};
        }
        cur = cur[path[i]];
      }
      cur[path[path.length - 1]] = value;
    }

    function renderSchemaField(field, value, onChange) {
      var wrap = el('div', { className: 'npb-field' }, [el('label', { textContent: field.label || field.name })]);
      var type = field.type || 'text';

      if (type === 'select') {
        var sel = el('select', {}, (field.options || []).map(function (opt) {
          var o = el('option', { value: opt.value, textContent: opt.label });
          if (String(value) === String(opt.value)) {
            o.selected = true;
          }
          return o;
        }));
        sel.addEventListener('change', function () { onChange(sel.value); });
        wrap.appendChild(sel);
      } else if (type === 'checkbox') {
        var cb = el('input', { type: 'checkbox', checked: Boolean(value) });
        cb.addEventListener('change', function () { onChange(cb.checked); });
        wrap.appendChild(cb);
      } else if (type === 'textarea') {
        var ta = el('textarea', { rows: field.rows || 4 });
        ta.value = String(value || '');
        ta.addEventListener('change', function () { onChange(ta.value); });
        wrap.appendChild(ta);
      } else if (type === 'image') {
        var inp = el('input', { type: 'text', value: String(value || ''), placeholder: 'images/pagebuilder/...' });
        inp.addEventListener('change', function () { onChange(inp.value); });
        var pickBtn = el('button', {
          type: 'button',
          className: 'npb-btn npb-btn-xs',
          textContent: t('choose_upload_image', 'Choose / Upload Image'),
          onclick: function () {
            openMediaPicker(function (url) {
              inp.value = url;
              onChange(url);
            });
          },
        });
        wrap.appendChild(inp);
        wrap.appendChild(pickBtn);
      } else if (type === 'global_template') {
        var gSel = el('select', {}, [el('option', { value: '0', textContent: t('select_global_sec', '-- Select Global Section --') })].concat(
          globalTemplatesCache.map(function (t) {
            var opt = el('option', { value: String(t.template_id), textContent: t.name });
            if (String(value) === String(t.template_id)) {
              opt.selected = true;
            }
            return opt;
          })
        ));
        gSel.addEventListener('change', function () { onChange(parseInt(gSel.value, 10) || 0); });
        wrap.appendChild(gSel);
      } else if (type === 'repeater') {
        var items = Array.isArray(value) ? cloneJson(value) : [];
        var listBox = el('div');
        function rebuildRepeater() {
          listBox.replaceChildren.apply(listBox, items.map(function (item, idx) {
            var subFields = (field.fields || []).map(function (sf) {
              return renderSchemaField(sf, item[sf.name] || '', function (nv) {
                items[idx][sf.name] = nv;
                onChange(cloneJson(items));
              });
            });
            return el('div', { className: 'npb-repeater-card' }, [
              el('div', { className: 'npb-repeater-head' }, [
                el('span', { textContent: t('item_num', 'Item #{0}', idx + 1) }),
                el('button', {
                  type: 'button',
                  className: 'npb-btn npb-btn-xs npb-btn-danger',
                  textContent: t('remove', 'Remove'),
                  onclick: function () {
                    items.splice(idx, 1);
                    onChange(cloneJson(items));
                    rebuildRepeater();
                  },
                }),
              ]),
            ].concat(subFields));
          }));
        }
        rebuildRepeater();
        var addItemBtn = el('button', {
          type: 'button',
          className: 'npb-btn npb-btn-xs npb-btn-primary',
          textContent: t('add_repeater_item', '+ Add Slide / Item'),
          onclick: function () {
            var blank = {};
            (field.fields || []).forEach(function (sf) { blank[sf.name] = ''; });
            items.push(blank);
            onChange(cloneJson(items));
            rebuildRepeater();
          },
        });
        wrap.appendChild(listBox);
        wrap.appendChild(addItemBtn);
      } else {
        var inpType = type === 'number' ? 'number' : (type === 'url' ? 'url' : 'text');
        var txt = el('input', { type: inpType, value: String(value !== undefined && value !== null ? value : '') });
        if (field.min !== undefined) { txt.min = String(field.min); }
        if (field.max !== undefined) { txt.max = String(field.max); }
        txt.addEventListener('change', function () {
          onChange(type === 'number' ? (parseInt(txt.value, 10) || 0) : txt.value);
        });
        wrap.appendChild(txt);
      }
      return wrap;
    }

    function renderStyleInput(node, label, path, placeholder) {
      var inp = el('input', {
        type: 'text',
        value: String(getPath(node.style, path, '')),
        placeholder: placeholder || '',
      });
      inp.addEventListener('change', function () {
        pushHistory();
        node.style = node.style || {};
        setPath(node.style, path, inp.value.trim());
        renderCanvas();
      });
      return el('div', { className: 'npb-field' }, [el('label', { textContent: label }), inp]);
    }

    function renderStyleSelect(node, label, path, options) {
      var current = String(getPath(node.style, path, ''));
      var sel = el('select', {}, options.map(function (opt) {
        var o = el('option', { value: opt[0], textContent: opt[1] });
        if (current === String(opt[0])) {
          o.selected = true;
        }
        return o;
      }));
      sel.addEventListener('change', function () {
        pushHistory();
        node.style = node.style || {};
        var v = sel.value;
        if (path[0] === 'layout' && path[1].indexOf('col_') === 0) {
          v = parseInt(v, 10) || '';
        }
        setPath(node.style, path, v);
        renderCanvas();
      });
      return el('div', { className: 'npb-field' }, [el('label', { textContent: label }), sel]);
    }

    function renderInspector() {
      var ctx = selectedId ? findNodeContext(selectedId) : null;
      if (!ctx) {
        inspectorPane.replaceChildren(el('p', { className: 'npb-muted', textContent: t('select_node_hint', 'Select any Container or Widget in the canvas to inspect and customize it.') }));
        return;
      }

      var node = ctx.node;
      var def = node.node_type === 'widget' ? widgetMap[node.widget_type] : null;
      var tabsBar = el('div', { className: 'npb-insp-tabs' }, [
        ['content', t('insp_content', 'Content')],
        ['style', t('insp_style', 'Style')],
        ['advanced', t('insp_advanced', 'Advanced')],
      ].map(function (tb) {
        return el('button', {
          type: 'button',
          className: inspectorTab === tb[0] ? 'is-active' : '',
          textContent: tb[1],
          onclick: function () {
            inspectorTab = tb[0];
            renderInspector();
          },
        });
      }));

      var panel = el('div');

      if (inspectorTab === 'content') {
        if (node.node_type === 'container') {
          panel.appendChild(renderStyleSelect(node, t('container_width', 'Container Width'), ['layout', 'width'], [
            ['', t('opt_auto', 'Auto')],
            ['container', t('opt_std_container', 'Standard Container')],
            ['container-fluid', t('opt_fluid', 'Full Width Fluid')],
            ['boxed', t('opt_boxed', 'Boxed (1140px)')],
            ['full', t('opt_full', 'Edge to Edge (100%)')],
          ]));
          panel.appendChild(renderStyleSelect(node, t('direction', 'Direction'), ['layout', 'direction'], [
            ['column', t('dir_column', 'Vertical (Column)')],
            ['row', t('dir_row', 'Horizontal (Row)')],
          ]));
          panel.appendChild(renderStyleSelect(node, t('wrap_row', 'Wrap (Row)'), ['layout', 'wrap'], [
            ['wrap', t('wrap', 'Wrap')],
            ['nowrap', t('nowrap', 'No Wrap')],
          ]));
          panel.appendChild(el('div', { className: 'npb-row-2' }, [
            renderStyleSelect(node, t('justify', 'Justify'), ['layout', 'justify'], [
              ['', t('opt_default', 'Default')], ['flex-start', t('opt_start', 'Start')], ['center', t('opt_center', 'Center')],
              ['flex-end', t('opt_end', 'End')], ['space-between', t('opt_space_between', 'Space Between')], ['space-around', t('opt_space_around', 'Space Around')],
            ]),
            renderStyleSelect(node, t('align_items', 'Align Items'), ['layout', 'align'], [
              ['', t('opt_default', 'Default')], ['stretch', t('opt_stretch', 'Stretch')], ['flex-start', t('opt_start', 'Start')],
              ['center', t('opt_center', 'Center')], ['flex-end', t('opt_end', 'End')],
            ]),
          ]));
          panel.appendChild(el('div', { className: 'npb-row-2' }, [
            renderStyleInput(node, t('gap', 'Gap'), ['layout', 'gap'], '16px'),
            renderStyleInput(node, t('min_height', 'Min Height'), ['layout', 'min_height'], '240px'),
          ]));
          panel.appendChild(el('div', { className: 'npb-row-2' }, [
            renderStyleSelect(node, t('desktop_cols', 'Desktop Cols (lg)'), ['layout', 'col_lg'], [
              ['', t('opt_auto', 'Auto')], ['12', '12/12 (100%)'], ['9', '9/12 (75%)'], ['8', '8/12 (66%)'],
              ['6', '6/12 (50%)'], ['4', '4/12 (33%)'], ['3', '3/12 (25%)'], ['2', '2/12 (16%)'],
            ]),
            renderStyleSelect(node, t('mobile_cols', 'Mobile Cols (xs)'), ['layout', 'col_xs'], [
              ['', t('opt_auto', 'Auto')], ['12', '12/12 (100%)'], ['6', '6/12 (50%)'], ['4', '4/12 (33%)'],
            ]),
          ]));
        } else if (def) {
          (def.schema || []).forEach(function (field) {
            var curVal = (node.settings && node.settings[field.name] !== undefined)
              ? node.settings[field.name]
              : field.default;
            panel.appendChild(renderSchemaField(field, curVal, function (newVal) {
              pushHistory();
              node.settings = node.settings || {};
              node.settings[field.name] = newVal;
              renderCanvas();
            }));
          });
        }
      } else if (inspectorTab === 'style') {
        var bpSelect = el('select', {}, [
          ['desktop', t('bp_desktop', 'Desktop (default)')],
          ['tablet', t('bp_tablet', 'Tablet (<= 991px)')],
          ['mobile', t('bp_mobile', 'Mobile (<= 767px)')],
        ].map(function (bp) {
          var o = el('option', { value: bp[0], textContent: bp[1] });
          if (styleBreakpoint === bp[0]) { o.selected = true; }
          return o;
        }));
        bpSelect.addEventListener('change', function () {
          styleBreakpoint = bpSelect.value;
          renderInspector();
        });
        panel.appendChild(el('div', { className: 'npb-field' }, [el('label', { textContent: t('spacing_bp', 'Spacing Breakpoint') }), bpSelect]));

        var bpLabel = t('device_' + styleBreakpoint, styleBreakpoint);
        panel.appendChild(el('div', { className: 'npb-field' }, [
          el('label', { textContent: t('margin', 'Margin') + ' (' + bpLabel + ')' }),
          el('div', { className: 'npb-row-4' }, [
            renderStyleInput(node, t('top', 'Top'), ['spacing', styleBreakpoint, 'mt'], '0px'),
            renderStyleInput(node, t('right', 'Right'), ['spacing', styleBreakpoint, 'mr'], '0px'),
            renderStyleInput(node, t('bottom', 'Bottom'), ['spacing', styleBreakpoint, 'mb'], '0px'),
            renderStyleInput(node, t('left', 'Left'), ['spacing', styleBreakpoint, 'ml'], '0px'),
          ]),
        ]));
        panel.appendChild(el('div', { className: 'npb-field' }, [
          el('label', { textContent: t('padding', 'Padding') + ' (' + bpLabel + ')' }),
          el('div', { className: 'npb-row-4' }, [
            renderStyleInput(node, t('top', 'Top'), ['spacing', styleBreakpoint, 'pt'], '0px'),
            renderStyleInput(node, t('right', 'Right'), ['spacing', styleBreakpoint, 'pr'], '0px'),
            renderStyleInput(node, t('bottom', 'Bottom'), ['spacing', styleBreakpoint, 'pb'], '0px'),
            renderStyleInput(node, t('left', 'Left'), ['spacing', styleBreakpoint, 'pl'], '0px'),
          ]),
        ]));

        panel.appendChild(el('div', { className: 'npb-row-2' }, [
          renderStyleInput(node, t('bg_color', 'Background Color'), ['background', 'color'], '#ffffff'),
          renderStyleInput(node, t('text_color', 'Text Color'), ['text_color'], '#111827'),
        ]));
        panel.appendChild(renderStyleInput(node, t('bg_gradient', 'Background Gradient'), ['background', 'gradient'], 'linear-gradient(135deg, #1e3a8a, #2563eb)'));

        var bgImgInput = el('input', {
          type: 'text',
          value: String(getPath(node.style, ['background', 'image'], '')),
          placeholder: 'images/pagebuilder/...',
        });
        bgImgInput.addEventListener('change', function () {
          pushHistory();
          node.style = node.style || {};
          setPath(node.style, ['background', 'image'], bgImgInput.value.trim());
        });
        var bgImgPick = el('button', {
          type: 'button',
          className: 'npb-btn npb-btn-xs',
          textContent: t('choose_bg_image', 'Choose Background Image'),
          onclick: function () {
            openMediaPicker(function (url) {
              pushHistory();
              node.style = node.style || {};
              setPath(node.style, ['background', 'image'], url);
              bgImgInput.value = url;
            });
          },
        });
        panel.appendChild(el('div', { className: 'npb-field' }, [el('label', { textContent: t('bg_image', 'Background Image') }), bgImgInput, bgImgPick]));

        panel.appendChild(el('div', { className: 'npb-row-2' }, [
          renderStyleSelect(node, t('bg_size', 'Bg Size'), ['background', 'size'], [['', 'Cover'], ['cover', 'Cover'], ['contain', 'Contain'], ['auto', t('opt_auto', 'Auto')]]),
          renderStyleSelect(node, t('bg_position', 'Bg Position'), ['background', 'position'], [['', t('opt_center', 'Center')], ['center center', t('opt_center', 'Center')], ['top center', t('top', 'Top')], ['bottom center', t('bottom', 'Bottom')]]),
        ]));
        panel.appendChild(el('div', { className: 'npb-row-2' }, [
          renderStyleInput(node, t('overlay_color', 'Overlay Color'), ['background', 'overlay_color'], '#000000'),
          renderStyleInput(node, t('overlay_opacity', 'Overlay Opacity'), ['background', 'overlay_opacity'], '0.35'),
        ]));
        panel.appendChild(el('div', { className: 'npb-row-2' }, [
          renderStyleSelect(node, t('text_align', 'Text Align'), ['text_align'], [['', t('opt_inherit', 'Inherit')], ['left', t('left', 'Left')], ['center', t('opt_center', 'Center')], ['right', t('right', 'Right')]]),
          renderStyleSelect(node, t('shadow', 'Shadow'), ['shadow'], [['none', t('opt_none', 'None')], ['sm', t('opt_small', 'Small')], ['md', t('opt_medium', 'Medium')], ['lg', t('opt_large', 'Large')]]),
        ]));
        panel.appendChild(el('div', { className: 'npb-row-4' }, [
          renderStyleInput(node, t('border_w', 'Border Width'), ['border', 'width'], '1px'),
          renderStyleSelect(node, t('border_style', 'Style'), ['border', 'style'], [['none', t('opt_none', 'None')], ['solid', t('border_solid', 'Solid')], ['dashed', t('border_dashed', 'Dashed')]]),
          renderStyleInput(node, t('color', 'Color'), ['border', 'color'], '#cbd5e1'),
          renderStyleInput(node, t('radius', 'Radius'), ['border', 'radius'], '8px'),
        ]));
      } else {
        if (node.node_type === 'widget' && def && Array.isArray(def.variants) && def.variants.length > 0) {
          var vSel = el('select', {}, def.variants.map(function (v) {
            var o = el('option', { value: v.key, textContent: v.label + ' (' + v.owner + ')' });
            if ((node.variant || 'default') === v.key) { o.selected = true; }
            return o;
          }));
          vSel.addEventListener('change', function () {
            pushHistory();
            node.variant = vSel.value;
            renderCanvas();
          });
          panel.appendChild(el('div', { className: 'npb-field' }, [el('label', { textContent: t('widget_variant', 'Widget Variant') }), vSel]));
        }
        panel.appendChild(renderStyleInput(node, t('custom_id', 'Custom HTML ID'), ['custom_id'], 'hero-section'));
        panel.appendChild(renderStyleInput(node, t('custom_classes', 'Custom CSS Classes (space separated)'), ['custom_classes'], 'my-section shadow-lg rounded-3'));

        var hideWrap = el('div', { className: 'npb-field' }, [el('label', { textContent: t('hide_on_devices', 'Hide on Devices') })]);
        ['desktop', 'tablet', 'mobile'].forEach(function (bp) {
          var checked = Boolean(getPath(node.style, ['hide_on', bp], false));
          var cb = el('input', { type: 'checkbox', checked: checked });
          cb.addEventListener('change', function () {
            pushHistory();
            node.style = node.style || {};
            setPath(node.style, ['hide_on', bp], cb.checked);
          });
          hideWrap.appendChild(el('label', { className: 'npb-inline-field' }, [cb, el('span', { textContent: ' ' + t('device_' + bp, bp) })]));
        });
        panel.appendChild(hideWrap);
      }

      inspectorPane.replaceChildren(
        el('div', { className: 'npb-muted', textContent: t('selected_node', 'Selected: {0} [{1}]', def ? widgetTitle(def) : t('container', 'Container'), node.id) }),
        tabsBar,
        panel
      );
    }

    // Save Layout
    document.getElementById('npb-save-btn').addEventListener('click', function () {
      var btn = document.getElementById('npb-save-btn');
      btn.disabled = true;
      apiPost('saveLayout', {
        layout_id: layout.layout_id,
        language_id: activeLangId,
        npb_tree_json: JSON.stringify(tree),
        meta_title: content.meta_title || '',
        meta_description: content.meta_description || '',
      }).then(function (r) {
        content = r.content;
        tree = r.content.tree || tree;
        setDirty(false);
        renderCanvas();
        showToast(t('layout_saved', 'Layout saved successfully.'));
      }).catch(function (e) {
        showToast(e.message);
      }).finally(function () {
        btn.disabled = false;
      });
    });

    // Save Template Modal (Page or Section)
    function openSaveTemplateModal(nodesToSave, defaultScope) {
      var dlg = document.getElementById('npb-template-dialog');
      var body = document.getElementById('npb-template-dialog-body');
      document.getElementById('npb-template-dialog-title').textContent = t('save_tpl_title', 'Save as Reusable Template');

      var nameInp = el('input', { type: 'text', placeholder: t('template_name', 'Template Name') });
      var catInp = el('input', { type: 'text', value: 'custom' });
      var globalCb = el('input', { type: 'checkbox' });
      var saveBtn = el('button', {
        type: 'button',
        className: 'npb-btn npb-btn-primary',
        textContent: t('save_tpl_btn', 'Save Template'),
        onclick: function () {
          apiPost('saveTemplate', {
            name: nameInp.value.trim(),
            scope: defaultScope,
            category: catInp.value.trim(),
            is_global: (defaultScope === 'section' && globalCb.checked) ? 1 : 0,
            npb_tree_json: JSON.stringify({ version: 1, nodes: nodesToSave }),
          }).then(function (r) {
            if (r.template.is_global) {
              globalTemplatesCache.push(r.template);
            }
            dlg.close();
            showToast(t('tpl_saved', 'Template saved: {0}', r.template.name));
          }).catch(function (e) { showToast(e.message); });
        },
      });

      var children = [
        el('div', { className: 'npb-field' }, [el('label', { textContent: t('template_name', 'Template Name') }), nameInp]),
        el('div', { className: 'npb-field' }, [el('label', { textContent: t('col_category', 'Category') }), catInp]),
      ];
      if (defaultScope === 'section') {
        children.push(el('div', { className: 'npb-field' }, [
          el('label', { className: 'npb-inline-field' }, [globalCb, el('span', { textContent: t('make_global', ' Make Global Linked Section (edits sync wherever linked)') })]),
        ]));
      }
      children.push(el('div', { className: 'npb-dialog-footer' }, [saveBtn]));
      body.replaceChildren.apply(body, children);
      dlg.showModal();
    }

    document.getElementById('npb-save-page-tpl-btn').addEventListener('click', function () {
      openSaveTemplateModal(cloneJson(tree.nodes || []), 'page');
    });

    // Browse & Insert Templates
    document.getElementById('npb-open-templates-btn').addEventListener('click', function () {
      var dlg = document.getElementById('npb-template-dialog');
      var body = document.getElementById('npb-template-dialog-body');
      document.getElementById('npb-template-dialog-title').textContent = t('insert_tpl_title', 'Insert Template / Section');
      body.replaceChildren(el('p', { textContent: t('loading_tpls', 'Loading templates...') }));
      dlg.showModal();

      apiPost('listTemplates', {}).then(function (res) {
        var rows = (res.templates || []).map(function (tpl) {
          var btns = [
            el('button', {
              type: 'button',
              className: 'npb-btn npb-btn-xs npb-btn-primary',
              textContent: t('insert_copy', 'Insert Copy'),
              onclick: function () {
                pushHistory();
                ((tpl.tree && tpl.tree.nodes) || []).forEach(function (n) {
                  tree.nodes.push(regenerateIds(n));
                });
                renderCanvas();
                dlg.close();
                showToast(t('inserted_copy', 'Inserted copy of {0}', tpl.name));
              },
            }),
          ];
          if (tpl.is_global) {
            btns.push(el('button', {
              type: 'button',
              className: 'npb-btn npb-btn-xs',
              textContent: t('link_global', 'Link Global'),
              onclick: function () {
                var gw = makeWidgetNode('global_template');
                gw.settings.template_id = tpl.template_id;
                insertNodeIntoSelectedOrRoot(gw);
                dlg.close();
              },
            }));
          }
          return el('tr', {}, [
            el('td', {}, [el('strong', { textContent: tpl.name })]),
            el('td', { textContent: tpl.scope }),
            el('td', { textContent: tpl.source_plugin }),
            el('td', {}, [el('div', { className: 'npb-table-actions' }, btns)]),
          ]);
        });
        body.replaceChildren(el('table', { className: 'npb-table' }, [
          el('thead', {}, [el('tr', {}, [
            el('th', { textContent: t('col_name', 'Name') }),
            el('th', { textContent: t('col_scope', 'Scope') }),
            el('th', { textContent: t('col_plugin', 'Plugin') }),
            el('th', { textContent: t('col_insert', 'Insert') }),
          ])]),
          el('tbody', {}, rows),
        ]));
      }).catch(function (e) {
        body.replaceChildren(el('p', { textContent: e.message }));
      });
    });

    // Layout Metadata & SEO Dialog
    document.getElementById('npb-layout-settings-btn').addEventListener('click', function () {
      var dlg = document.getElementById('npb-layout-dialog');
      var body = document.getElementById('npb-layout-dialog-body');
      document.getElementById('npb-layout-dialog-title').textContent = t('settings_seo_title', 'Layout Settings & SEO');

      var titleInp = el('input', { type: 'text', value: layout.title || '' });
      var keyInp = el('input', { type: 'text', value: layout.layout_type === 'landing' ? (layout.slug || '') : (layout.layout_key || '') });
      var tplSel = el('select', {}, [el('option', { value: '', textContent: t('all_templates_global', 'All templates (Global)') })].concat(
        (boot.installedTemplates || []).map(function (tpl) {
          var o = el('option', { value: tpl.key, textContent: tpl.name });
          if (layout.template_key === tpl.key) { o.selected = true; }
          return o;
        })
      ));
      var metaTitleInp = el('input', { type: 'text', value: content.meta_title || '' });
      var metaDescInp = el('textarea', { rows: 3 });
      metaDescInp.value = content.meta_description || '';

      var applyBtn = el('button', {
        type: 'button',
        className: 'npb-btn npb-btn-primary',
        textContent: t('save_settings', 'Save Settings'),
        onclick: function () {
          var payload = {
            layout_id: layout.layout_id,
            language_id: activeLangId,
            title: titleInp.value.trim(),
            template_key: tplSel.value,
            status: layout.status,
            sort_order: layout.sort_order,
            meta_title: metaTitleInp.value.trim(),
            meta_description: metaDescInp.value.trim(),
          };
          if (layout.layout_type === 'landing') {
            payload.slug = keyInp.value.trim();
          } else {
            payload.layout_key = keyInp.value.trim();
          }
          apiPost('updateLayoutMeta', payload).then(function (r) {
            layout = r.layout;
            if (r.content) {
              content.meta_title = r.content.meta_title || '';
              content.meta_description = r.content.meta_description || '';
            } else {
              content.meta_title = metaTitleInp.value.trim();
              content.meta_description = metaDescInp.value.trim();
            }
            document.getElementById('npb-editor-title').textContent = layout.title;
            document.getElementById('npb-editor-key').textContent = layout.layout_key;
            dlg.close();
            showToast(t('settings_updated', 'Settings & SEO saved.'));
          }).catch(function (e) { showToast(e.message); });
        },
      });

      body.replaceChildren(
        el('div', { className: 'npb-field' }, [el('label', { textContent: t('layout_title', 'Layout Title') }), titleInp]),
        el('div', { className: 'npb-field' }, [el('label', { textContent: layout.layout_type === 'landing' ? t('col_slug_url', 'Slug / URL') : t('col_zone_key', 'Zone Key') }), keyInp]),
        el('div', { className: 'npb-field' }, [el('label', { textContent: t('col_template_scope', 'Template Scope') }), tplSel]),
        el('div', { className: 'npb-field' }, [el('label', { textContent: t('meta_title_lang', 'SEO Meta Title (current language)') }), metaTitleInp]),
        el('div', { className: 'npb-field' }, [el('label', { textContent: t('meta_desc_lang', 'SEO Meta Description (current language)') }), metaDescInp]),
        el('div', { className: 'npb-dialog-footer' }, [applyBtn])
      );
      dlg.showModal();
    });

    renderPalette();
    renderCanvas();
    renderInspector();
  }

  document.addEventListener('DOMContentLoaded', init);
})();
