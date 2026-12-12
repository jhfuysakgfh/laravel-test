const uploadForm = document.getElementById('demo-upload-form');
const videoInput = document.getElementById('video-file');
const uploadButton = uploadForm.querySelector('button[type="submit"]');
const progressPanel = document.getElementById('demo-upload-progress');
const progressMeter = document.getElementById('demo-upload-meter');
const progressPercent = document.getElementById('demo-upload-percent');
const uploadStatus = document.getElementById('demo-upload-status');
const uploadErrors = document.getElementById('demo-upload-errors');
let activeUpload;

videoInput.addEventListener('change', () => {
    const tooLarge = videoInput.files[0]?.size > Number(videoInput.dataset.maxBytes);
    videoInput.setCustomValidity(tooLarge ? 'Choose an MP4 no larger than 1 GB.' : '');
    if (tooLarge) videoInput.reportValidity();
});

function showProgress(fraction) {
    const percent = Math.floor(100 * Math.min(fraction, 1));
    progressMeter.value = percent;
    progressPercent.textContent = `${percent}%`;
}

function savingVideo() {
    showProgress(1);
    uploadStatus.textContent = 'Upload complete. Saving your video…';
}

function uploadRequest(url, body, token, onProgress, onUploadComplete) {
    return new Promise((resolve, reject) => {
        const request = new XMLHttpRequest();
        request.open('POST', url);
        request.responseType = 'json';
        request.setRequestHeader('Accept', 'application/json');
        request.setRequestHeader('X-CSRF-TOKEN', token);
        if (onProgress) {
            request.upload.addEventListener('progress', progress => {
                if (progress.lengthComputable && progress.total > 0) {
                    onProgress(progress.loaded / progress.total);
                }
            });
        }
        if (onUploadComplete) {
            request.upload.addEventListener('load', onUploadComplete);
        }
        request.addEventListener('load', () => {
            if (request.status >= 200 && request.status < 300) {
                resolve(request.response);
            } else {
                reject({ status: request.status, response: request.response });
            }
        });
        request.addEventListener('error', () => reject({ status: 0 }));
        request.send(body);
    });
}

async function sendChunk(url, chunk, token, progress) {
    const body = new FormData();
    body.set('chunk', chunk, 'chunk.bin');
    for (let attempt = 0; ; attempt++) {
        try {
            await uploadRequest(url, body, token, progress);
            return;
        } catch (error) {
            if (attempt === 2 || (error.status !== 0 && error.status < 500)) throw error;
            progress(0);
            await new Promise(resolve => setTimeout(resolve, 500 * (attempt + 1)));
        }
    }
}

async function sendLargeVideo(file, details, token) {
    if (activeUpload?.file !== file) {
        const start = new FormData();
        start.set('size', file.size);
        start.set('name', file.name);
        const session = await uploadRequest(uploadForm.dataset.chunkStart, start, token);
        if (!session?.chunkSize || !session.chunkUrl || !session.finishUrl) throw { status: 401 };
        activeUpload = { file, ...session, uploaded: new Map() };
    }

    const { chunkSize, chunkUrl, finishUrl, uploaded } = activeUpload;
    const chunkCount = Math.ceil(file.size / chunkSize);
    const chunkBase = chunkUrl.slice(0, chunkUrl.lastIndexOf('/') + 1);
    const progress = new Map(uploaded);
    const updateProgress = () => showProgress([...progress.values()].reduce((sum, bytes) => sum + bytes, 0) / file.size);
    updateProgress();

    let next = 0;
    let failure;
    async function worker() {
        while (!failure && next < chunkCount) {
            const index = next++;
            if (uploaded.has(index)) continue;
            const chunk = file.slice(index * chunkSize, (index + 1) * chunkSize);
            try {
                await sendChunk(chunkBase + index, chunk, token, fraction => {
                    progress.set(index, chunk.size * fraction);
                    updateProgress();
                });
                uploaded.set(index, chunk.size);
                progress.set(index, chunk.size);
                updateProgress();
            } catch (error) {
                failure ??= error;
            }
        }
    }

    await Promise.all(Array.from({ length: Math.min(3, chunkCount) }, worker));
    if (failure) throw failure;

    savingVideo();
    details.delete('video');
    return uploadRequest(finishUrl, details, token);
}

function showUploadErrors(error) {
    const { status, response } = error;
    let messages;
    if (status === 422 && response?.errors) {
        messages = Object.values(response.errors).flat();
    } else if (status === 413) {
        messages = ['The upload exceeded this server’s limit. Choose a smaller MP4.'];
    } else if (status === 401 || status === 419) {
        messages = ['Your session expired. Sign in again before uploading.'];
    } else if (status === 404 || status === 410) {
        activeUpload = undefined;
        messages = ['This upload expired. Select Upload video to start again.'];
    } else if (status === 0 && activeUpload) {
        messages = ['The connection was interrupted. Select Upload video to retry the unfinished parts.'];
    } else {
        messages = [response?.message && status < 500 ? response.message
            : 'The upload could not finish. Check your demo video list before trying again.'];
    }

    uploadErrors.replaceChildren(...messages.map(message => {
        const item = document.createElement('li');
        item.textContent = message;
        return item;
    }));
    uploadErrors.hidden = false;
    progressPanel.hidden = true;
}

const classPicker = document.getElementById('video-classes');
if (classPicker) {
    const subject = document.getElementById('video-subject');
    const [placeholder, ...options] = subject.options;
    const other = options.find(option => option.value === 'other');
    const otherField = document.getElementById('video-other-subject');
    const otherInput = document.getElementById('video-subject-name');

    function updateOtherSubject() {
        const needsName = subject.value === 'other';
        otherField.hidden = !needsName;
        otherInput.disabled = !needsName;
        otherInput.required = needsName;
    }

    function updateSubjects() {
        const subjectIds = classPicker.selectedOptions[0]?.dataset.subjects?.split(',') ?? [];
        const selectedSubject = subject.value;
        const commonSubjects = options.filter(option => subjectIds.includes(option.value));

        placeholder.textContent = 'Select a subject';
        if (!classPicker.value) placeholder.textContent = 'Select a class range first';
        if (classPicker.value) commonSubjects.push(other);
        subject.replaceChildren(placeholder, ...commonSubjects);
        subject.value = commonSubjects.some(option => option.value === selectedSubject) ? selectedSubject : '';
        updateOtherSubject();
    }

    classPicker.addEventListener('change', updateSubjects);
    subject.addEventListener('change', updateOtherSubject);
    updateSubjects();
}

uploadForm.addEventListener('submit', async event => {
    event.preventDefault();
    if (uploadButton.disabled) return;

    const file = videoInput.files[0];
    if (!file) return;

    const details = new FormData(uploadForm);
    const token = details.get('_token');
    const large = file.size >= Number(uploadForm.dataset.chunkThreshold);
    uploadButton.disabled = true;
    videoInput.disabled = true;
    uploadErrors.hidden = true;
    progressPanel.hidden = false;
    progressMeter.removeAttribute('value');
    progressPercent.textContent = '';
    uploadStatus.textContent = 'Uploading video…';

    try {
        const result = large ? await sendLargeVideo(file, details, token)
            : await uploadRequest(uploadForm.action, details, token, showProgress, savingVideo);
        if (!result?.redirect) throw { status: 401 };
        window.location.assign(result.redirect);
    } catch (error) {
        showUploadErrors(error);
        uploadButton.disabled = false;
        videoInput.disabled = false;
    }
});
