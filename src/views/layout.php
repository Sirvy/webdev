<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>File Manager</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="assets/img/favicon.ico" data-next-head=""/>
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="fm">
    <aside class="fm-sidebar">
        <div class="fm-toolbar">
            <button class="fm-btn" id="fm-btn-refresh">Refresh</button>
            <button class="fm-btn" id="fm-btn-new-file">+ File</button>
            <button class="fm-btn" id="fm-btn-new-folder">+ Folder</button>
            <button class="fm-btn" id="fm-btn-rename-folder" disabled>Rename folder</button>
            <button class="fm-btn fm-btn-danger" id="fm-btn-delete-folder" disabled>Delete folder</button>
        </div>
        <div class="fm-path" id="fm-current-folder-path">No folder selected</div>
        <div id="fm-tree" class="fm-tree"></div>
    </aside>

    <section class="fm-main">
        <div class="fm-main-toolbar">
            <div class="fm-path" id="fm-current-file-path">No file selected</div>
            <div class="fm-main-btns">
                <button class="fm-btn fm-btn-primary" id="fm-btn-save" disabled>Save (Ctrl+S)</button>
                <button class="fm-btn" id="fm-btn-download" disabled style="display: none;">Download</button>
                <button class="fm-btn" id="fm-btn-open" disabled>Open in new tab</button>
                <button class="fm-btn" id="fm-btn-rename-file" disabled>Rename file</button>
                <button class="fm-btn fm-btn-danger" id="fm-btn-delete-file" disabled>Delete file</button>
            </div>
        </div>
        <div id="fm-editor" class="fm-editor" spellcheck="false" readonly
                  placeholder="Select a file from the tree to load its contents..."></div>
        <div class="fm-status" id="fm-status">Ready.</div>
    </section>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/ace/1.43.3/ace.min.js"></script>
<script>
    const FM_API_BASE = '<?= ROOT_DIR ?>/api/filemanager';
    const FILE_PATH_PREFIX = '<?= FILE_PATH_PREFIX ?>';
</script>
<script src="assets/js/resizer.js"></script>
<script src="assets/js/app.js"></script>

</body>
</html>
