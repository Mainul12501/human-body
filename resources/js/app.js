async function initializeAnatomyViewer() {
    const host = document.querySelector('#anatomy-viewer');

    if (!host || host.__anatomyViewer) {
        return;
    }

    const { AnatomyViewer } = await import('./anatomy/AnatomyViewer.js');
    const viewer = new AnatomyViewer(host);
    host.__anatomyViewer = viewer;
    viewer.init();
}

document.addEventListener('DOMContentLoaded', initializeAnatomyViewer);
document.addEventListener('livewire:navigated', initializeAnatomyViewer);
