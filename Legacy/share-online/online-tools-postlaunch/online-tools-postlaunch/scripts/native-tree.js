(function (window, document) {
    'use strict';

    function addImage(parent, source, className) {
        var image = document.createElement('img');
        image.src = source;
        image.width = 18;
        image.height = 18;
        if (className) image.className = className;
        parent.insertBefore(image, parent.firstChild);
        return image;
    }

    window.buildTree = function (treeId) {
        var tree = document.getElementById(treeId);
        if (!tree) return;

        tree.querySelectorAll('li.folder').forEach(function (folder) {
            var contents = folder.querySelector(':scope > ul');
            var folderImage = addImage(folder, 'images/icons/tree/_open.gif');
            var isRoot = folder.classList.contains('root');
            var branchPrefix = isRoot ? 'R' : (folder.nextElementSibling ? 'T' : 'L');
            var toggleImage = addImage(folder, 'images/icons/tree/' + branchPrefix + 'minus.gif');

            function setExpanded(expanded) {
                toggleImage.src = 'images/icons/tree/' + branchPrefix + (expanded ? 'minus' : 'plus') + '.gif';
                folderImage.src = 'images/icons/tree/_' + (expanded ? 'open' : 'closed') + '.gif';
                if (contents) contents.style.display = expanded ? '' : 'none';
                folder.classList.toggle('f-open', expanded);
            }

            toggleImage.addEventListener('click', function () {
                setExpanded(!folder.classList.contains('f-open'));
            });
            setExpanded(folder.classList.contains('f-open'));

            if (contents) {
                contents.querySelectorAll(':scope > li.docs').forEach(function (item, index, items) {
                    var branch = index === items.length - 1 ? 'L.gif' : 'T.gif';
                    addImage(item.querySelector(':scope > span'), 'images/icons/tree/' + branch);
                });
            }
        });

        tree.querySelectorAll('li.docs').forEach(function (item) {
            var span = item.querySelector(':scope > span');
            if (span) addImage(span, 'images/icons/tree/_doc.gif');
        });
    };
}(window, document));
