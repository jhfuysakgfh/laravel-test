const chapterList = document.getElementById('additional-chapters');
const chapterTemplate = document.getElementById('additional-chapter-template');
const addChapter = document.getElementById('append-chapter');
const limit = Number(chapterList.dataset.limit);

function updateChapterControls() {
    addChapter.disabled = chapterList.children.length >= limit;
    chapterList.querySelectorAll('[data-remove-chapter]').forEach(button => { button.hidden = false; });
}

addChapter.hidden = false;
updateChapterControls();

addChapter.addEventListener('click', () => {
    const usedIndexes = Array.from(chapterList.children, item => item.dataset.chapterItem);
    const index = Array.from({ length: limit }, (_, position) => String(position))
        .find(position => !usedIndexes.includes(position));
    if (index === undefined) return;

    const item = chapterTemplate.content.firstElementChild.cloneNode(true);
    item.dataset.chapterItem = index;
    const input = item.querySelector('input');
    input.name = `additional_chapters[${index}]`;
    chapterList.appendChild(item);
    updateChapterControls();
    input.focus();
});

chapterList.addEventListener('click', event => {
    const remove = event.target.closest('[data-remove-chapter]');
    if (!remove) return;

    remove.closest('[data-chapter-item]').remove();
    updateChapterControls();
    addChapter.focus();
});
