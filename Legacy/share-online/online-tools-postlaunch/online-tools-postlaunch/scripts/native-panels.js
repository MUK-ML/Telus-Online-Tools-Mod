(function () {
    'use strict';

    var panelDefinitions = [
        { id: 'files-panel', title: 'Projects', url: 'pages/vendors-view.php', column: 'sideColumn1', height: null },
        { id: 'panel2', title: 'Search', url: 'pages/search.php', column: 'sideColumn1', height: 100 },
        { id: 'panel3', title: 'Filter', url: 'pages/filter.php', column: 'sideColumn1', height: 90 },
        { id: 'mainPanel', title: 'Issues', url: 'pages/issues-view.php', column: 'mainColumn', height: null }
    ];
    var currentMainPanelUrl = 'pages/issues-view.php';

    function runPanelScripts(container) {
        Array.prototype.forEach.call(container.querySelectorAll('script'), function (script) {
            if (script.src) {
                var external = document.createElement('script');
                external.src = script.src;
                document.head.appendChild(external);
            } else if (script.textContent) {
                window.eval(script.textContent);
            }
            script.remove();
        });
    }

    function loadPanelContent(panel, url, title) {
        if (!panel || !url) return;

        if (panel.id === 'mainPanel') currentMainPanelUrl = url;

        if (title) {
            panel.querySelector('.panel-header h2').textContent = title;
        }

        fetch(url, { credentials: 'same-origin' })
            .then(function (response) {
                if (!response.ok) throw new Error('Panel request failed: ' + response.status);
                return response.text();
            })
            .then(function (html) {
                var content = panel.querySelector('.panel-pad');
                content.innerHTML = html;
                runPanelScripts(content);

                if (panel.id === 'files-panel' && typeof window.buildTree === 'function') {
                    window.buildTree('tree1');
                }
                if (panel.id === 'panel3') bindFilter();
            })
            .catch(function (error) {
                console.error(error);
            });
    }

    function bindNavigation() {
        var navigation = document.getElementById('desktopNavbar');
        if (!navigation) return;

        navigation.addEventListener('click', function (event) {
            var link = event.target.closest('a');
            if (!link || !link.getAttribute('href') || link.getAttribute('href') === '#') return;

            var target = new URL(link.href, window.location.href);
            if (target.origin !== window.location.origin) return;

            event.preventDefault();
            loadPanelContent(document.getElementById('mainPanel'), target.href, link.textContent.trim());
        });
    }

    function bindExport() {
        var exportLink = document.getElementById('menuIssuesExport');
        if (!exportLink) return;

        exportLink.addEventListener('click', function (event) {
            event.preventDefault();
            var currentUrl = new URL(currentMainPanelUrl, window.location.href);
            var project = currentUrl.searchParams.get('project') || '-1';
            var vendor = currentUrl.searchParams.get('vendor') || '0';
            var action = currentUrl.searchParams.get('action') || '';
            var term = currentUrl.searchParams.get('term') || '';
            var filter = document.getElementById('filter_status');
            var status = currentUrl.searchParams.get('filter_status') || (filter ? filter.value : '0');
            var url = 'pages/task-export-excel.php?ajax=true&project=' + encodeURIComponent(project) +
                '&vendor=' + encodeURIComponent(vendor) +
                '&filter_status=' + encodeURIComponent(status) +
                '&action=' + encodeURIComponent(action) +
                '&term=' + encodeURIComponent(term);

            showNotification('Preparing File for Downloading');
            fetch(url, { credentials: 'same-origin' })
                .then(function (response) {
                    if (!response.ok) throw new Error('Export request failed: ' + response.status);
                    return response.json();
                })
                .then(function (result) {
                    if (!result.status) throw new Error(result.message || 'Export failed.');
                    window.location.href = result.path;
                })
                .catch(function (error) {
                    console.error(error);
                    showNotification(error.message);
                });
        });
    }

    function bindFilter() {
        var filter = document.getElementById('filter_status');
        if (!filter || filter.dataset.bound === 'true') return;

        filter.dataset.bound = 'true';
        filter.addEventListener('change', function () {
            var url = new URL(currentMainPanelUrl, window.location.href);
            url.searchParams.set('filter_status', filter.value || '0');
            loadPanelContent(document.getElementById('mainPanel'), url.href, 'Issues');
        });
    }

    window.applyIssueStatusFilter = function (value) {
        var url = new URL(currentMainPanelUrl, window.location.href);
        url.searchParams.set('filter_status', value || '0');
        loadPanelContent(document.getElementById('mainPanel'), url.href, 'Issues');
    };

    function showNotification(message) {
        var notification = document.getElementById('nativeNotification');
        if (!notification) {
            notification = document.createElement('div');
            notification.id = 'nativeNotification';
            notification.style.cssText = 'position:fixed;top:76px;left:calc(200px + (100% - 200px)/2);transform:translateX(-50%);z-index:10000;width:min(560px,calc(100% - 240px));padding:16px 24px;background:#e8f5e9;border:2px solid #388e3c;border-radius:4px;box-shadow:0 3px 12px rgba(0,0,0,.3);font:bold 16px Arial,sans-serif;line-height:1.4;text-align:center;white-space:pre-line;color:#1b5e20;';
            document.body.appendChild(notification);
        }
        var plainMessage = document.createElement('div');
        plainMessage.innerHTML = String(message).replace(/<br\s*\/?>/gi, '\n');
        notification.textContent = plainMessage.textContent.replace(/<br\s*\/?>/gi, '\n');
        notification.style.display = 'block';
        clearTimeout(notification.hideTimer);
        notification.hideTimer = setTimeout(function () {
            notification.style.display = 'none';
        }, 5000);
    }

    window.NativePanels = window.NativePanels || {};
    window.NativePanels.loadMainPanel = function (options) {
        loadPanelContent(options.element, options.url || options.contentURL, options.title);
    };
    window.NativePanels.notify = showNotification;

    window.addEventListener('DOMContentLoaded', function () {
        var sideColumn = document.getElementById('sideColumn1');
        var mainColumn = document.getElementById('mainColumn');
        if (!sideColumn || !mainColumn) return;

        panelDefinitions.forEach(function (definition) {
            var column = document.getElementById(definition.column);
            var panel = document.createElement('section');
            panel.id = definition.id;
            panel.className = 'panel expanded';
            if (definition.height) panel.style.height = definition.height + 'px';
            panel.innerHTML = '<div class="panel-header"><h2>' + definition.title + '</h2></div>' +
                '<div class="panel-pad"></div>';
            column.appendChild(panel);
            loadPanelContent(panel, definition.url);
        });

        bindNavigation();
        bindExport();

        var treeScript = document.createElement('script');
        treeScript.src = 'scripts/native-tree.js';
        treeScript.onload = function () {
            var tree = document.querySelector('#files-panel #tree1');
            if (tree && typeof window.buildTree === 'function') {
                window.buildTree('tree1');
            }
        };
        document.head.appendChild(treeScript);
    });
}());
