
const editor = ace.edit("fm-editor");
editor.setTheme("ace/theme/monokai");
editor.session.setMode("ace/mode/php");
editor.setShowPrintMargin(false);

let fmSelectedFileNode = null;
let fmSelectedFile = {
    path: '',
    type: '',
    size: null,
    mtime: null
}

let fmSelectedFolderNode = null;
let fmSelectedFolder = {
    path: '',
    type: '',
    size: null,
    mtime: null
}

function fmSetStatus(text) {
    const el = document.getElementById('fm-status');
    if (el) el.textContent = text;
}

function fmSetCurrentFilePath(path) {
    const el = document.getElementById('fm-current-file-path');
    if (!el) return;
    if (!path) {
        el.textContent = 'No file selected';
        return;
    }
    el.innerHTML = 'File: <strong>/' + path + '</strong>';
}

function fmSetCurrentFolderPath(path) {
    const el = document.getElementById('fm-current-folder-path');
    if (!el) return;
    if (!path) {
        el.textContent = 'No folder selected';
        return;
    }
    el.innerHTML = 'Folder: <strong>/' + path + '</strong>';
}

function fmHumanSize(bytes) {
    if (bytes === null || bytes === undefined || isNaN(bytes)) return '–';
    const b = Number(bytes);
    if (b < 1024) return b + ' B';
    const kb = b / 1024;
    if (kb < 1024) return kb.toFixed(1) + ' KB';
    const mb = kb / 1024;
    if (mb < 1024) return mb.toFixed(1) + ' MB';
    const gb = mb / 1024;
    return gb.toFixed(1) + ' GB';
}

function fmDirname(path) {
    if (!path) return '';
    const idx = path.lastIndexOf('/');
    if (idx === -1) return '';
    return path.substring(0, idx);
}

async function fmApiGet(action, params = {}) {
    let path;
    switch (action) {
        case 'list':
            path = FM_API_BASE + '/list';
            break;
        case 'readFile':
            path = FM_API_BASE + '/read-file';
            break;
        default:
            throw new Error('Unsupported GET action: ' + action);
    }

    const url = new URL(path, window.location.origin);
    if (params.path !== undefined) {
        url.searchParams.set('path', params.path);
    }

    const response = await fetch(url.toString(), {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
            'Cache-Control': 'no-cache'
        },
        cache: 'no-store'
    });

    if (!response.ok) {
        throw new Error('HTTP ' + response.status);
    }

    const json = await response.json();
    if (!json.success) {
        throw new Error(json.error || 'Unknown error');
    }
    return json.data;
}

async function fmApiPost(action, payload) {
    let path;
    switch (action) {
        case 'createFile':
            path = FM_API_BASE + '/create-file';
            break;
        case 'deleteFile':
            path = FM_API_BASE + '/delete-file';
            break;
        case 'renameFile':
            path = FM_API_BASE + '/rename-file';
            break;
        case 'createDir':
            path = FM_API_BASE + '/create-dir';
            break;
        case 'deleteDir':
            path = FM_API_BASE + '/delete-dir';
            break;
        case 'renameDir':
            path = FM_API_BASE + '/rename-dir';
            break;
        case 'saveFile':
            path = FM_API_BASE + '/save-file';
            break;
        default:
            throw new Error('Unsupported POST action: ' + action);
    }

    const url = new URL(path, window.location.origin);
    const form = new FormData();
    Object.entries(payload || {}).forEach(([k, v]) => form.append(k, v));

    const response = await fetch(url.toString(), {
        method: 'POST',
        body: form
    });

    if (!response.ok) {
        throw new Error('HTTP ' + response.status);
    }

    const json = await response.json();
    if (!json.success) {
        throw new Error(json.error || 'Unknown error');
    }
    return json.data;
}

// Tree rendering

function fmCreateNode(item) {
    const li = document.createElement('li');
    const isDir = item.type === 'dir';
    const hasChildren = !!item.hasChildren;

    li.className = 'fm-node ' + (isDir ? 'fm-node-folder' : 'fm-node-file') + (isDir ? ' collapsed' : '');
    if (item.path === '') {
        li.classList.add('fm-root-node');
    }
    li.dataset.path = item.path;
    li.dataset.type = item.type;
    if (item.size !== undefined) li.dataset.size = item.size;
    if (item.mtime !== undefined) li.dataset.mtime = item.mtime;

    const toggle = document.createElement('span');
    toggle.className = 'fm-toggle';
    toggle.textContent = isDir ? (hasChildren ? '▶' : '') : '';
    li.appendChild(toggle);

    const icon = document.createElement('span');
    icon.className = 'fm-icon';

    if (isDir) {
        icon.textContent = '📁';
    } else {
        const ext = item.name.split('.').pop().toLowerCase();

        let emoji = '📄';

        const imageExts = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'];
        const archiveExts = ['zip', 'rar', '7z', 'tar', 'gz'];
        const videoExts = ['mp4', 'mkv', 'mov', 'avi'];
        const audioExts = ['mp3', 'wav', 'flac', 'ogg'];
        const codeExts  = ['js', 'ts', 'json', 'html', 'css', 'py', 'java', 'c', 'cpp', 'rb', 'php'];

        if (imageExts.includes(ext)) emoji = '🖼️';
        else if (archiveExts.includes(ext)) emoji = '📚';
        else if (videoExts.includes(ext)) emoji = '🎬';
        else if (audioExts.includes(ext)) emoji = '🎵';
        else if (codeExts.includes(ext)) emoji = '#️⃣';

        icon.textContent = emoji;
    }

    li.appendChild(icon);

    const name = document.createElement('span');
    name.className = 'fm-name';
    name.textContent = item.name;
    li.appendChild(name);

    const children = document.createElement('ul');
    children.className = 'fm-children';
    li.appendChild(children);

    li.addEventListener('click', async (e) => {

        e.stopPropagation();
        const clickedToggle = e.target === toggle;
        const clickedIconOrName = e.target === icon || e.target === name || e.target === li;

        if (clickedToggle || (clickedIconOrName && isDir)) {
            await fmToggleDir(li);
        }

        fmSelectNode(li);

        if (!isDir) {
            await fmLoadFileContents(li.dataset.path);
        }
    });
    updateButtons();

    return li;
}

async function fmToggleDir(node) {
    if (!node || node.dataset.type !== 'dir') return;

    const path = node.dataset.path || '';
    const childrenContainer = node.querySelector('.fm-children');
    const isCollapsed = node.classList.contains('collapsed');
    const toggleEl = node.querySelector('.fm-toggle');

    if (isCollapsed && childrenContainer && !childrenContainer.dataset.loaded) {
        try {
            fmSetStatus('Loading ' + (path ? '/' + path : '/') + '…');
            const data = await fmApiGet('list', { path });
            childrenContainer.innerHTML = '';

            for (const dir of data.directories) {
                childrenContainer.appendChild(fmCreateNode(dir));
            }
            for (const file of data.files) {
                childrenContainer.appendChild(fmCreateNode(file));
            }

            childrenContainer.dataset.loaded = '1';
            fmSetStatus('Loaded ' + (path ? '/' + path : '/') + ' (' + (data.directories.length + data.files.length) + ' items)');
        } catch (err) {
            fmSetStatus('Error loading directory: ' + err.message);
            return;
        }
    }

    if (node.classList.contains('collapsed')) {
        node.classList.remove('collapsed');
        node.classList.add('expanded');
        if (toggleEl) toggleEl.textContent = '▼';
    } else {
        node.classList.remove('expanded');
        node.classList.add('collapsed');
        if (toggleEl) toggleEl.textContent = '▶';
    }
}

function fmSelectNode(node) {
    const isDir = node.dataset.type === 'dir';

    if (isDir) {

        if (fmSelectedFolderNode === node) return;

        if (fmSelectedFolderNode) {
            fmSelectedFolderNode.classList.remove('fm-node-selected');
        }
        fmSelectedFolderNode = node;

        if (node) {
            node.classList.add('fm-node-selected');
            fmSelectedFolder = {
                path: node.dataset.path || '',
                type: node.dataset.type || '',
                size: node.dataset.size ? parseInt(node.dataset.size, 10) : null,
                mtime: node.dataset.mtime ? parseInt(node.dataset.mtime, 10) : null
            };
            fmSetCurrentFolderPath(fmSelectedFolder.path);
        } else {
            fmSelectedFolder = { path: '', type: '', size: null, mtime: null };
            fmSetCurrentFolderPath('');
        }

    } else {

        if (fmSelectedFileNode === node) return;

        if (fmSelectedFileNode) {
            fmSelectedFileNode.classList.remove('fm-node-selected');
        }
        fmSelectedFileNode = node;

        if (node) {
            node.classList.add('fm-node-selected');
            fmSelectedFile = {
                path: node.dataset.path || '',
                type: node.dataset.type || '',
                size: node.dataset.size ? parseInt(node.dataset.size, 10) : null,
                mtime: node.dataset.mtime ? parseInt(node.dataset.mtime, 10) : null
            };
            fmSetCurrentFilePath(fmSelectedFile.path);
        } else {
            fmSelectedFolder = { path: '', type: '', size: null, mtime: null };
            fmSetCurrentFilePath('');
        }

    }
    updateButtons();
}

async function fmLoadRoot() {
    const tree = document.getElementById('fm-tree');
    if (!tree) return;
    tree.innerHTML = '';

    try {
        fmSetStatus('Loading root…');
        const data = await fmApiGet('list', { path: '' });

        const rootItem = {
            name: '/',
            path: '',
            type: 'dir',
            hasChildren: true
        };

        const rootUl = document.createElement('ul');
        rootUl.className = 'fm-tree-root';

        const rootNode = fmCreateNode(rootItem);
        rootNode.classList.remove('collapsed');
        rootNode.classList.add('expanded');

        const childrenContainer = rootNode.querySelector('.fm-children');
        for (const dir of data.directories) {
            childrenContainer.appendChild(fmCreateNode(dir));
        }
        for (const file of data.files) {
            childrenContainer.appendChild(fmCreateNode(file));
        }
        childrenContainer.dataset.loaded = '1';

        rootUl.appendChild(rootNode);
        tree.appendChild(rootUl);

        fmSetStatus('Root loaded.');
    } catch (err) {
        fmSetStatus('Error loading root: ' + err.message);
    }
}

async function fmReloadTree() {
    await fmLoadRoot();
}

async function fmLoadFileContents(path) {
    if (!editor) return;

    if (!path) {
        editor.setValue('');
        return;
    }

    try {
        fmSetStatus('Reading file /' + path + '…');
        const data = await fmApiGet('readFile', { path });

        let contents = '';
        if (typeof data === 'string') {
            contents = data;
        } else if (data && typeof data === 'object') {
            contents = data.contents !== undefined ? data.contents : '';
        }

        let ext = path.split('.').pop().toLowerCase()
        if (ext === 'js') ext = 'javascript';
        editor.session.setMode(`ace/mode/${ext}`);
        editor.setValue(contents, -1);

        fmSetStatus('File loaded: /' + path);
    } catch (err) {
        editor.setValue('')
        fmSetStatus('Error reading file: ' + err.message);
        alert('Error reading file: ' + err.message);
    }
    updateButtons();
}

async function fmSaveCurrentFile() {
    const saveBtn = document.getElementById('fm-btn-save');
    if (!editor || !saveBtn) return;

    if (!fmSelectedFile || !fmSelectedFile.path) {
        alert('Select a file to save.');
        return;
    }
    const path = fmSelectedFile.path;
    const contents = editor.getValue();

    try {
        fmSetStatus('Saving /' + path + '…');
        saveBtn.disabled = true;
        await fmApiPost('saveFile', { path, contents });
        fmSetStatus('Saved /' + path);
    } catch (err) {
        fmSetStatus('Error saving file: ' + err.message);
        alert('Error saving file: ' + err.message);
    } finally {
        saveBtn.disabled = false;
    }
}

async function fmCreateFile() {
    if (!fmSelectedFolder || !fmSelectedFolder.path) {
        return
    }
    let basePath = fmSelectedFolder.path;
    const name = prompt('New file name (relative to ' + (basePath ? '/' + basePath : '/') + '):');
    if (!name) return;
    const fullPath = basePath ? basePath + '/' + name : name;

    try {
        fmSetStatus('Creating file /' + fullPath + '…');
        await fmApiPost('createFile', { path: fullPath, contents: '' });
        await fmReloadTree();
        fmSetStatus('Created file /' + fullPath);
    } catch (err) {
        fmSetStatus('Error creating file: ' + err.message);
        alert('Error: ' + err.message);
    }
    updateButtons();
}

async function fmCreateFolder() {
    if (!fmSelectedFolder || !fmSelectedFolder.path) {
        return
    }
    let basePath = fmSelectedFolder.path;
    const name = prompt('New folder name (relative to ' + (basePath ? '/' + basePath : '/') + '):');
    if (!name) return;
    const fullPath = basePath ? basePath + '/' + name : name;

    try {
        fmSetStatus('Creating folder /' + fullPath + '…');
        await fmApiPost('createDir', { path: fullPath });
        await fmReloadTree();
        fmSetStatus('Created folder /' + fullPath);
    } catch (err) {
        fmSetStatus('Error creating folder: ' + err.message);
        alert('Error: ' + err.message);
    }
    updateButtons();
}

async function fmRenameFolder() {
    if (!fmSelectedFolder || !fmSelectedFolder.path) {
        alert('Select a folder first.');
        return;
    }
    const currentName = fmSelectedFolder.path.split('/').pop();
    const newName = prompt('New name for folder "' + currentName + '":', currentName);
    if (!newName || newName === currentName) return;

    const parent = fmDirname(fmSelectedFolder.path);
    const newPath = parent ? parent + '/' + newName : newName;

    try {
        fmSetStatus('Renaming…');
        await fmApiPost('renameDir', { oldPath: fmSelectedFolder.path, newPath });
        await fmReloadTree();
        fmSetStatus('Renamed to /' + newPath);
    } catch (err) {
        fmSetStatus('Error renaming: ' + err.message);
        alert('Error: ' + err.message);
    }
    updateButtons();
}


async function fmRenameFile() {
    if (!fmSelectedFile || !fmSelectedFile.path) {
        alert('Select a file first.');
        return;
    }
    const currentName = fmSelectedFile.path.split('/').pop();
    const newName = prompt('New name for file "' + currentName + '":', currentName);
    if (!newName || newName === currentName) return;

    const parent = fmDirname(fmSelectedFile.path);
    const newPath = parent ? parent + '/' + newName : newName;

    try {
        fmSetStatus('Renaming…');
        await fmApiPost('renameFile', { oldPath: fmSelectedFile.path, newPath });
        await fmReloadTree();
        fmSetStatus('Renamed to /' + newPath);
    } catch (err) {
        fmSetStatus('Error renaming: ' + err.message);
        alert('Error: ' + err.message);
    }
    updateButtons();
}

async function fmDeleteFolder() {
    if (!fmSelectedFolder || !fmSelectedFolder.path) {
        alert('Select a folder first.');
        return;
    }
    const ok = confirm('Delete folder "/' + fmSelectedFolder.path + '"? (Contents will be deleted recursively.)');
    if (!ok) return;

    try {
        fmSetStatus('Deleting…');
        await fmApiPost('deleteDir', { path: fmSelectedFolder.path });
        await fmReloadTree();
        fmSetStatus('Deleted.');
    } catch (err) {
        fmSetStatus('Error deleting: ' + err.message);
        alert('Error: ' + err.message);
    }
    updateButtons();
}

async function fmDeleteFile() {
    if (!fmSelectedFile || !fmSelectedFile.path) {
        alert('Select a file first.');
        return;
    }
    const ok = confirm('Delete file "/' + fmSelectedFile.path + '"?');
    if (!ok) return;

    try {
        fmSetStatus('Deleting…');
        await fmApiPost('deleteFile', { path: fmSelectedFile.path });
        await fmReloadTree();
        fmSetStatus('Deleted.');
        const editor = document.getElementById('fm-editor');
        if (editor) {
            editor.value = '';
            editor.readOnly = true;
            editor.placeholder = 'Select a file from the tree to load its contents...';
        }
    } catch (err) {
        fmSetStatus('Error deleting: ' + err.message);
        alert('Error: ' + err.message);
    }
    updateButtons();
}

function updateButtons() {
    const btnNewFile = document.getElementById('fm-btn-new-file');
    const btnNewFolder = document.getElementById('fm-btn-new-folder');
    const btnRenameFolder = document.getElementById('fm-btn-rename-folder');
    const btnDeleteFolder = document.getElementById('fm-btn-delete-folder');
    const btnRenameFile = document.getElementById('fm-btn-rename-file');
    const btnDeleteFile = document.getElementById('fm-btn-delete-file');
    const btnSave = document.getElementById('fm-btn-save');
    const btnOpenFile = document.getElementById('fm-btn-open');

    if (fmSelectedFolder.path) {
        if (btnNewFile) btnNewFile.disabled = false;
        if (btnNewFolder) btnNewFolder.disabled = false;
        if (btnRenameFolder) btnRenameFolder.disabled = false;
        if (btnDeleteFolder) btnDeleteFolder.disabled = false;
    }

    if (fmSelectedFile.path) {
        if (btnRenameFile) btnRenameFile.disabled = false;
        if (btnDeleteFile) btnDeleteFile.disabled = false;
        if (btnSave) btnSave.disabled = false;
        if (btnOpenFile) btnOpenFile.disabled = false;
    }

    if (!fmSelectedFolder.path) {
        if (btnNewFile) btnNewFile.disabled = true;
        if (btnNewFolder) btnNewFolder.disabled = true;
        if (btnRenameFolder) btnRenameFolder.disabled = true;
        if (btnDeleteFolder) btnDeleteFolder.disabled = true;
    }

    if (!fmSelectedFile.path) {
        if (btnRenameFile) btnRenameFile.disabled = true;
        if (btnDeleteFile) btnDeleteFile.disabled = true;
        if (btnSave) btnSave.disabled = true;
        if (btnOpenFile) btnOpenFile.disabled = true;
    }
}

function fmSetupUi() {
    const btnRefresh = document.getElementById('fm-btn-refresh');
    const btnNewFile = document.getElementById('fm-btn-new-file');
    const btnNewFolder = document.getElementById('fm-btn-new-folder');
    const btnRenameFolder = document.getElementById('fm-btn-rename-folder');
    const btnDeleteFolder = document.getElementById('fm-btn-delete-folder');
    const btnRenameFile = document.getElementById('fm-btn-rename-file');
    const btnDeleteFile = document.getElementById('fm-btn-delete-file');
    const btnSave = document.getElementById('fm-btn-save');
    const btnOpenFile = document.getElementById('fm-btn-open');

    if (btnRefresh) btnRefresh.addEventListener('click', fmReloadTree);
    if (btnNewFile) btnNewFile.addEventListener('click', fmCreateFile);
    if (btnNewFolder) btnNewFolder.addEventListener('click', fmCreateFolder);
    if (btnRenameFolder) btnRenameFolder.addEventListener('click', fmRenameFolder);
    if (btnDeleteFolder) btnDeleteFolder.addEventListener('click', fmDeleteFolder);
    if (btnRenameFile) btnRenameFile.addEventListener('click', fmRenameFile);
    if (btnDeleteFile) btnDeleteFile.addEventListener('click', fmDeleteFile);
    if (btnSave) btnSave.addEventListener('click', fmSaveCurrentFile);
    if (btnOpenFile) btnOpenFile.addEventListener('click', function openInNewTab() {
        if (!fmSelectedFile || !fmSelectedFile.path) {
            return;
        }

        window.open(FILE_PATH_PREFIX + '/' + fmSelectedFile.path, '_blank');
    });

    // Ctrl+S to save
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            fmSaveCurrentFile();
        }
    });
}

document.addEventListener('DOMContentLoaded', async () => {
    fmSetupUi();
    await fmLoadRoot();
});