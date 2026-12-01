@extends('layouts.app')

@push('styles')
<style>
    .profile-hero { padding: 22px; overflow: hidden; }
    .profile-avatar { position:relative; width: 70px; height: 70px; display: grid; place-items: center; overflow:hidden; border-radius: 10px; font-size: 24px; font-weight: 700; background: var(--ais-primary-soft); border: 1px solid var(--ais-accent-border); color: var(--ais-accent-text); }
    .profile-picture-preview { width:52px; height:52px; object-fit:cover; border-radius:15px; }
    .profile-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 9px; }
    .profile-chip { display: inline-flex; align-items: center; gap: 6px; padding: 5px 9px; border-radius: 999px; color: var(--text-muted); background: rgba(255,255,255,.035); border: 1px solid rgba(255,255,255,.07); font-size: 10px; font-weight: 650; }
    .profile-form-card { padding: 22px; }

    .agent-self-profile-page { max-width: 1120px; }
    .agent-my-profile-workspace { padding: 26px; overflow: hidden; }
    .agent-profile-header { display: flex; align-items: center; gap: 18px; }
    .agent-profile-header .profile-avatar { width: 78px; height: 78px; flex: 0 0 78px; border-radius: 21px; }
    .agent-profile-identity { flex: 1 1 auto; min-width: 0; }
    .agent-profile-identity .page-title { margin: 3px 0 0; }
    .agent-profile-subtitle { margin-top: 5px; color: var(--ais-text-secondary); font-size: 13px; }
    .agent-profile-actions { display: flex; flex: 0 0 auto; align-items: center; gap: 12px; margin-left: auto; }
    .agent-profile-picture-change { white-space: nowrap; }
    .agent-profile-picture-remove { padding: 4px 2px; color: var(--ais-text-muted); background: none; border: 0; font-size: 11px; font-weight: 600; white-space: nowrap; }
    .agent-profile-picture-remove:hover, .agent-profile-picture-remove:focus-visible { color: var(--ais-danger); }
    .agent-profile-divider { height: 1px; margin: 23px 0 20px; background: color-mix(in srgb, var(--ais-border-strong) 58%, transparent); }
    .agent-profile-information { max-width: 900px; }
    .agent-profile-information .section-title { margin-bottom: 4px; }
    .agent-profile-information .form-label { margin-bottom: 6px; color: var(--ais-text-secondary); font-size: 12px; font-weight: 620; }
    .agent-profile-information .form-control { min-height: 42px; color: var(--ais-text); background: color-mix(in srgb, var(--ais-surface-secondary) 78%, transparent); border: 1px solid var(--ais-border-strong); border-radius: 9px; box-shadow: none; }
    .agent-profile-information .form-control:focus { color: var(--ais-text); background: var(--ais-surface-secondary); border-color: var(--ais-accent); box-shadow: 0 0 0 3px var(--ais-accent-ring); }
    .agent-profile-information .form-control::placeholder { color: var(--ais-text-muted); }
    .agent-profile-password { margin-top: 22px; padding-top: 18px; border-top: 1px solid color-mix(in srgb, var(--ais-border-strong) 48%, transparent); }
    .agent-profile-password .section-title { font-size: 14px; }
    .agent-profile-picture-input { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); clip-path: inset(50%); white-space: nowrap; }
    .agent-profile-picture-status { margin-top: 12px; color: var(--ais-danger); font-size: 12px; }

    .agent-picture-dialog { width: min(660px, calc(100vw - 56px)); max-width: none; max-height: min(90vh, 820px); margin: auto; padding: 0; overflow: visible; color: var(--ais-text); background: transparent; border: 0; }
    .agent-picture-dialog::backdrop { background: rgba(10,13,17,.56); }
    .agent-picture-dialog[open] { animation: agentCropDialogIn 230ms cubic-bezier(.22, 1, .36, 1) both; }
    .agent-picture-dialog-panel { max-height: min(90vh, 820px); overflow-y: auto; padding: 27px 30px 24px; background: var(--ais-surface-elevated); border: 1px solid var(--ais-border); border-radius: var(--ais-radius-lg); box-shadow: 0 18px 48px rgba(0,0,0,.28); }
    .agent-picture-dialog-head { display:flex; align-items:center; justify-content:space-between; gap:16px; }
    .agent-picture-dialog-kicker { color:var(--ais-accent); font-size:10px; font-weight:750; letter-spacing:.14em; text-transform:uppercase; }
    .agent-picture-dialog-title { margin:8px 0 4px; color:var(--ais-text); font-size:22px; font-weight:700; letter-spacing:-.03em; }
    .agent-picture-dialog-help { margin:0 0 18px; color:var(--ais-text-muted); font-size:12px; }
    .agent-picture-close { width:36px; height:36px; display:grid; place-items:center; flex:0 0 36px; color:var(--ais-text-secondary); background:var(--ais-surface-secondary); border:1px solid var(--ais-border); border-radius:9px; }
    .agent-picture-close:hover, .agent-picture-close:focus-visible { color:var(--ais-text); border-color:var(--ais-accent-border); }
    .agent-crop-stage { position:relative; width:min(520px, 100%); height:min(410px, 46vh); margin:0 auto; overflow:hidden; background:color-mix(in srgb, var(--ais-surface-secondary) 86%, transparent); border:1px solid var(--ais-border); border-radius:12px; }
    .agent-crop-canvas { width:100%; height:100%; display:block; cursor:grab; touch-action:none; }
    .agent-crop-canvas:active { cursor:grabbing; }
    .agent-crop-frame { position:absolute; top:50%; left:50%; width:min(360px, calc(100% - 40px), calc(46vh - 40px)); aspect-ratio:1; transform:translate(-50%,-50%); border:1px solid var(--ais-accent); border-radius:21px; box-shadow:0 0 0 999px rgba(4,7,12,.48), 0 0 0 1px color-mix(in srgb, var(--ais-accent) 20%, transparent); pointer-events:none; }
    .agent-crop-controls { width:min(520px,100%); margin:17px auto 0; }
    .agent-crop-zoom-label { display:flex; align-items:center; justify-content:space-between; gap:14px; margin-bottom:7px; color:var(--ais-text-secondary); font-size:12px; font-weight:620; }
    .agent-crop-zoom-value { color:var(--ais-text); font-variant-numeric:tabular-nums; }
    .agent-crop-slider-row { display:flex; align-items:center; gap:12px; }
    .agent-crop-zoom-button { width:30px; height:30px; display:grid; place-items:center; flex:0 0 30px; color:var(--ais-text-secondary); background:var(--ais-surface-secondary); border:1px solid var(--ais-border); border-radius:8px; }
    .agent-crop-zoom-button:hover, .agent-crop-zoom-button:focus-visible { color:var(--ais-accent); border-color:var(--ais-accent-border); }
    .agent-crop-slider { width:100%; accent-color:var(--ais-accent); }
    .agent-crop-error { min-height:18px; margin:8px 0 0; color:var(--ais-danger); font-size:11px; }
    .agent-crop-dialog-actions { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-top:17px; }
    .agent-crop-dialog-actions-right { display:flex; align-items:center; gap:8px; }
    .agent-crop-reset { color:var(--ais-text-secondary); background:transparent; border:0; font-size:12px; font-weight:620; }
    .agent-crop-reset:hover, .agent-crop-reset:focus-visible { color:var(--ais-accent); }
    @keyframes agentCropDialogIn { from { opacity:0; transform:translateY(8px) scale(.97); } to { opacity:1; transform:translateY(0) scale(1); } }
    @keyframes agentCropBackdropIn { from { opacity:0; } to { opacity:1; } }
    @media (prefers-reduced-motion: reduce) { .agent-picture-dialog[open], .agent-picture-dialog::backdrop { animation:none; } }
</style>
@endpush

@section('content')
@php
    $isOwnProfile = $profile->id === auth()->id();
    $isSelfProfile = $isOwnProfile;
    $initials = collect(preg_split('/\s+/', trim($profile->name)))->filter()->take(2)->map(fn ($word) => strtoupper(substr($word, 0, 1)))->implode('');
    $categoryName = $profile->role === 'agent' ? ($categories->firstWhere('id', $profile->agent_category_id)?->name ?? 'Regular Agent') : null;
    $consultantName = $profile->role === 'agent' ? ($consultants->firstWhere('id', $profile->consultant_id)?->name ?? 'Not assigned') : null;
@endphp

<div class="reveal {{ $isSelfProfile ? 'agent-self-profile-page' : '' }}">
    @if (! $isOwnProfile && auth()->user()->role === 'admin')
        <a href="{{ route('admin.agents') }}" class="btn btn-sm btn-outline-light mb-3"><i class="bi bi-arrow-left me-1"></i> Back to Agents</a>
    @elseif (! $isOwnProfile && auth()->user()->role === 'staff')
        <a href="{{ route('profiles') }}" class="btn btn-sm btn-outline-light mb-3"><i class="bi bi-arrow-left me-1"></i> Back to Agents</a>
    @endif

    @if ($isSelfProfile)
        <div class="glass agent-my-profile-workspace">
            <header class="agent-profile-header">
                <div class="profile-avatar" id="agentProfileAvatar" data-profile-avatar>
                    <span>{{ $initials ?: 'U' }}</span>
                    @if ($profile->profile_picture_path)
                        <img id="agentProfileAvatarImage" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profile->profile_picture_path) }}" alt="" aria-hidden="true" onerror="this.remove()">
                    @endif
                </div>
                <div class="agent-profile-identity">
                    <div class="muted small">My Profile</div>
                    <h2 class="page-title">{{ $profile->name }}</h2>
                    <div class="profile-meta">
                        <span class="profile-chip"><i class="bi bi-person-badge" aria-hidden="true"></i>{{ ucfirst($profile->role) }}</span>
                        <span class="status-pill status-{{ $profile->status ?? 'active' }}">{{ ucfirst($profile->status ?? 'active') }}</span>
                        @if ($categoryName)<span class="profile-chip"><i class="bi bi-tag" aria-hidden="true"></i>{{ $categoryName }}</span>@endif
                        @if ($consultantName)<span class="profile-chip"><i class="bi bi-headset" aria-hidden="true"></i>{{ $consultantName }}</span>@endif
                    </div>
                    <div class="agent-profile-subtitle">{{ $profile->email }}</div>
                </div>
                <div class="agent-profile-actions">
                    <button class="btn btn-primary btn-sm agent-profile-picture-change" id="changeAgentProfilePicture" type="button"><i class="bi bi-camera me-1" aria-hidden="true"></i>Change profile picture</button>
                    <form id="removeAgentProfilePictureForm" method="POST" action="{{ route('profile.picture.destroy') }}" @if (! $profile->profile_picture_path) hidden @endif>
                        @csrf @method('DELETE')
                        <button class="agent-profile-picture-remove" id="removeAgentProfilePicture" type="submit">Remove picture</button>
                    </form>
                </div>
            </header>

            <form id="agentProfilePictureUpload" method="POST" action="{{ route('profile.picture.store') }}" enctype="multipart/form-data">
                @csrf
                <input class="agent-profile-picture-input" id="agent_profile_picture" name="profile_picture" type="file" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" aria-label="Choose profile picture" tabindex="-1">
            </form>
            <div class="agent-profile-picture-status" id="agentProfilePictureStatus" role="status" aria-live="polite" hidden></div>

            <div class="agent-profile-divider" role="presentation"></div>

            <section class="agent-profile-information" aria-labelledby="agentProfileInformationHeading">
                <div class="page-header mb-3">
                    <div>
                        <h3 class="section-title" id="agentProfileInformationHeading">Profile Information</h3>
                        <p class="page-subtitle mb-0">Keep your contact and account details accurate.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="name">Name</label><input id="name" class="form-control" name="name" value="{{ old('name', $profile->name) }}" maxlength="100" autocomplete="name" required></div>
                        <div class="col-md-6"><label class="form-label" for="email">Email</label><input id="email" class="form-control" name="email" type="email" value="{{ old('email', $profile->email) }}" autocomplete="email" required></div>
                        <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input id="phone" class="form-control" name="phone" type="tel" value="{{ old('phone', $profile->phone) }}" maxlength="30" autocomplete="tel"></div>
                    </div>

                    <div class="agent-profile-password" id="password">
                        <h3 class="section-title mb-1">Password &amp; Security</h3>
                        <p class="page-subtitle mb-3">Leave these blank unless you want to change your password.</p>
                        <div class="row g-3">
                            <div class="col-lg-4"><label class="form-label" for="current_password">Current Password</label><input id="current_password" class="form-control" type="password" name="current_password" autocomplete="current-password"></div>
                            <div class="col-lg-4"><label class="form-label" for="new_password">New Password</label><input id="new_password" class="form-control" type="password" name="password" minlength="8" autocomplete="new-password"></div>
                            <div class="col-lg-4"><label class="form-label" for="password_confirmation">Confirm New Password</label><input id="password_confirmation" class="form-control" type="password" name="password_confirmation" minlength="8" autocomplete="new-password"></div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save Changes</button></div>
                </form>
            </section>
        </div>

        <dialog class="agent-picture-dialog" id="agentPictureCropDialog" aria-labelledby="agentPictureCropTitle">
            <div class="agent-picture-dialog-panel">
                <div class="agent-picture-dialog-head">
                    <span class="agent-picture-dialog-kicker">Profile Picture</span>
                    <button class="agent-picture-close" id="closeAgentPictureCrop" type="button" aria-label="Close picture editor"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                </div>
                <h2 class="agent-picture-dialog-title" id="agentPictureCropTitle">Edit profile picture</h2>
                <p class="agent-picture-dialog-help">Drag to reposition. Use the slider to zoom.</p>
                <div class="agent-crop-stage" id="agentCropStage">
                    <canvas class="agent-crop-canvas" id="agentCropCanvas" tabindex="0" role="img" aria-label="Profile picture crop preview. Drag to reposition."></canvas>
                    <div class="agent-crop-frame" id="agentCropFrame" aria-hidden="true"></div>
                </div>
                <div class="agent-crop-controls">
                    <label class="agent-crop-zoom-label" for="agentCropZoom">
                        <span>Zoom</span><output class="agent-crop-zoom-value" id="agentCropZoomValue" for="agentCropZoom">100%</output>
                    </label>
                    <div class="agent-crop-slider-row">
                        <button class="agent-crop-zoom-button" id="agentCropZoomOut" type="button" aria-label="Zoom out"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                        <input class="agent-crop-slider" id="agentCropZoom" type="range" min="1" max="3" step="0.01" value="1" aria-label="Zoom">
                        <button class="agent-crop-zoom-button" id="agentCropZoomIn" type="button" aria-label="Zoom in"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                    </div>
                    <p class="agent-crop-error" id="agentCropError" role="status" aria-live="polite"></p>
                </div>
                <div class="agent-crop-dialog-actions">
                    <button class="agent-crop-reset" id="resetAgentPictureCrop" type="button">Reset</button>
                    <div class="agent-crop-dialog-actions-right">
                        <button class="btn btn-outline-light btn-sm" id="cancelAgentPictureCrop" type="button">Cancel</button>
                        <button class="btn btn-primary btn-sm" id="saveAgentPictureCrop" type="button"><i class="bi bi-check2 me-1" aria-hidden="true"></i>Save</button>
                    </div>
                </div>
            </div>
        </dialog>

        @push('scripts')
            <script>
                (() => {
                    const fileInput = document.getElementById('agent_profile_picture');
                    const uploadForm = document.getElementById('agentProfilePictureUpload');
                    const changeButton = document.getElementById('changeAgentProfilePicture');
                    const removeForm = document.getElementById('removeAgentProfilePictureForm');
                    const removeButton = document.getElementById('removeAgentProfilePicture');
                    const avatar = document.getElementById('agentProfileAvatar');
                    const dialog = document.getElementById('agentPictureCropDialog');
                    const closeButton = document.getElementById('closeAgentPictureCrop');
                    const cancelButton = document.getElementById('cancelAgentPictureCrop');
                    const saveButton = document.getElementById('saveAgentPictureCrop');
                    const resetButton = document.getElementById('resetAgentPictureCrop');
                    const zoomSlider = document.getElementById('agentCropZoom');
                    const zoomValue = document.getElementById('agentCropZoomValue');
                    const canvas = document.getElementById('agentCropCanvas');
                    const cropFrame = document.getElementById('agentCropFrame');
                    const cropError = document.getElementById('agentCropError');
                    const profileStatus = document.getElementById('agentProfilePictureStatus');
                    if (!fileInput || !uploadForm || !dialog || !canvas || !cropFrame || !avatar) return;

                    const context = canvas.getContext('2d');
                    const maxUploadBytes = 5 * 1024 * 1024;
                    let imageSource = null;
                    let imageObjectUrl = null;
                    let originalFile = null;
                    let zoom = 1;
                    let offsetX = 0;
                    let offsetY = 0;
                    let dragging = false;
                    let pointerX = 0;
                    let pointerY = 0;
                    let saving = false;

                    function setProfileStatus(message, isError = false) {
                        profileStatus.textContent = message;
                        profileStatus.hidden = !message;
                        profileStatus.style.color = message ? (isError ? 'var(--ais-danger)' : 'var(--ais-success)') : '';
                    }

                    function cropGeometry() {
                        const canvasRect = canvas.getBoundingClientRect();
                        const frameRect = cropFrame.getBoundingClientRect();
                        return {width: canvasRect.width, height: canvasRect.height, left: frameRect.left - canvasRect.left, top: frameRect.top - canvasRect.top, size: frameRect.width};
                    }

                    function imageDimensions() {
                        return {width: imageSource?.width || imageSource?.naturalWidth || 0, height: imageSource?.height || imageSource?.naturalHeight || 0};
                    }

                    function constrainPosition(geometry, scale) {
                        const dimensions = imageDimensions();
                        const extraX = Math.max(0, dimensions.width * scale - geometry.size);
                        const extraY = Math.max(0, dimensions.height * scale - geometry.size);
                        offsetX = Math.min(extraX / 2, Math.max(-extraX / 2, offsetX));
                        offsetY = Math.min(extraY / 2, Math.max(-extraY / 2, offsetY));
                    }

                    function drawCropPreview() {
                        if (!imageSource || !context) return;
                        const rect = canvas.getBoundingClientRect();
                        if (!rect.width || !rect.height) return;
                        const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
                        const backingWidth = Math.round(rect.width * pixelRatio);
                        const backingHeight = Math.round(rect.height * pixelRatio);
                        if (canvas.width !== backingWidth || canvas.height !== backingHeight) {
                            canvas.width = backingWidth;
                            canvas.height = backingHeight;
                        }
                        const geometry = cropGeometry();
                        const dimensions = imageDimensions();
                        const baseScale = Math.max(geometry.size / dimensions.width, geometry.size / dimensions.height);
                        const scale = baseScale * zoom;
                        constrainPosition(geometry, scale);
                        context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
                        context.clearRect(0, 0, geometry.width, geometry.height);
                        context.imageSmoothingEnabled = true;
                        context.imageSmoothingQuality = 'high';
                        const left = geometry.left + (geometry.size - dimensions.width * scale) / 2 + offsetX;
                        const top = geometry.top + (geometry.size - dimensions.height * scale) / 2 + offsetY;
                        context.drawImage(imageSource, left, top, dimensions.width * scale, dimensions.height * scale);
                        zoomValue.value = `${Math.round(zoom * 100)}%`;
                        zoomValue.textContent = `${Math.round(zoom * 100)}%`;
                    }

                    async function loadImage(file) {
                        if (window.createImageBitmap) {
                            try { return await createImageBitmap(file, {imageOrientation: 'from-image'}); }
                            catch (error) { /* HTML image decoding also applies EXIF orientation. */ }
                        }
                        imageObjectUrl = URL.createObjectURL(file);
                        const image = new Image();
                        image.src = imageObjectUrl;
                        await image.decode();
                        return image;
                    }

                    function clearCropSession() {
                        if (imageSource && typeof imageSource.close === 'function') imageSource.close();
                        if (imageObjectUrl) URL.revokeObjectURL(imageObjectUrl);
                        imageSource = null;
                        imageObjectUrl = null;
                        originalFile = null;
                        fileInput.value = '';
                        zoom = 1;
                        offsetX = 0;
                        offsetY = 0;
                        saving = false;
                        saveButton.disabled = false;
                        saveButton.innerHTML = '<i class="bi bi-check2 me-1" aria-hidden="true"></i>Save';
                        cropError.textContent = '';
                        changeButton.focus({preventScroll: true});
                    }

                    function setAvatarImage(url) {
                        let image = avatar.querySelector('img');
                        if (!url) {
                            image?.remove();
                            return;
                        }
                        if (!image) {
                            image = document.createElement('img');
                            image.alt = '';
                            image.setAttribute('aria-hidden', 'true');
                            image.addEventListener('error', () => image.remove(), {once: true});
                            avatar.append(image);
                        }
                        image.src = url;
                    }

                    function clamp(value, min, max) {
                        return Math.min(max, Math.max(min, value));
                    }

                    async function exportCrop() {
                        const geometry = cropGeometry();
                        const dimensions = imageDimensions();
                        const scale = Math.max(geometry.size / dimensions.width, geometry.size / dimensions.height) * zoom;
                        constrainPosition(geometry, scale);
                        const drawLeft = geometry.left + (geometry.size - dimensions.width * scale) / 2 + offsetX;
                        const drawTop = geometry.top + (geometry.size - dimensions.height * scale) / 2 + offsetY;
                        const sourceX = clamp((geometry.left - drawLeft) / scale, 0, dimensions.width);
                        const sourceY = clamp((geometry.top - drawTop) / scale, 0, dimensions.height);
                        const sourceSize = Math.min(geometry.size / scale, dimensions.width - sourceX, dimensions.height - sourceY);
                        const outputCanvas = document.createElement('canvas');
                        outputCanvas.width = 512;
                        outputCanvas.height = 512;
                        const outputContext = outputCanvas.getContext('2d');
                        outputContext.imageSmoothingEnabled = true;
                        outputContext.imageSmoothingQuality = 'high';
                        outputContext.drawImage(imageSource, sourceX, sourceY, sourceSize, sourceSize, 0, 0, 512, 512);
                        const extension = (originalFile.name.split('.').pop() || '').toLowerCase();
                        const preferredType = originalFile.type === 'image/png' || extension === 'png' ? 'image/png'
                            : originalFile.type === 'image/webp' || extension === 'webp' ? 'image/webp' : 'image/jpeg';
                        let blob = await new Promise(resolve => outputCanvas.toBlob(resolve, preferredType, .94));
                        let mime = blob?.type || preferredType;
                        if (!blob) throw new Error('The cropped image could not be prepared. Please choose another image.');
                        if (blob.size > maxUploadBytes && mime !== 'image/jpeg') {
                            blob = await new Promise(resolve => outputCanvas.toBlob(resolve, 'image/jpeg', .88));
                            mime = 'image/jpeg';
                        }
                        if (!blob || blob.size > maxUploadBytes) throw new Error('The cropped image is still larger than 5 MB. Please use a different image.');
                        const suffix = mime === 'image/png' ? 'png' : mime === 'image/webp' ? 'webp' : 'jpg';
                        return new File([blob], `agent-profile-${Date.now()}.${suffix}`, {type: mime});
                    }

                    changeButton.addEventListener('click', () => fileInput.click());
                    fileInput.addEventListener('change', async () => {
                        const file = fileInput.files?.[0];
                        if (!file) return;
                        const extension = (file.name.split('.').pop() || '').toLowerCase();
                        const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                        if (!allowedExtensions.includes(extension) || (file.type && !allowedTypes.includes(file.type)) || file.size > maxUploadBytes) {
                            setProfileStatus(file.size > maxUploadBytes ? 'Choose an image smaller than 5 MB.' : 'Choose a JPG, PNG, or WEBP image.', true);
                            fileInput.value = '';
                            return;
                        }
                        setProfileStatus('');
                        try {
                            originalFile = file;
                            imageSource = await loadImage(file);
                            const dimensions = imageDimensions();
                            if (!dimensions.width || !dimensions.height) throw new Error('This image could not be opened. Please choose another file.');
                            zoom = 1;
                            offsetX = 0;
                            offsetY = 0;
                            zoomSlider.value = '1';
                            dialog.showModal();
                            closeButton.focus();
                            requestAnimationFrame(drawCropPreview);
                        } catch (error) {
                            cropError.textContent = error.message || 'This image could not be opened. Please choose another file.';
                            if (dialog.open) dialog.close();
                            else clearCropSession();
                        }
                    });

                    zoomSlider.addEventListener('input', () => {
                        zoom = Number(zoomSlider.value);
                        drawCropPreview();
                    });
                    document.getElementById('agentCropZoomOut').addEventListener('click', () => {
                        zoom = clamp(zoom - .1, 1, 3);
                        zoomSlider.value = String(zoom);
                        drawCropPreview();
                    });
                    document.getElementById('agentCropZoomIn').addEventListener('click', () => {
                        zoom = clamp(zoom + .1, 1, 3);
                        zoomSlider.value = String(zoom);
                        drawCropPreview();
                    });
                    resetButton.addEventListener('click', () => {
                        zoom = 1;
                        offsetX = 0;
                        offsetY = 0;
                        zoomSlider.value = '1';
                        cropError.textContent = '';
                        drawCropPreview();
                    });

                    canvas.addEventListener('pointerdown', event => {
                        if (!imageSource) return;
                        dragging = true;
                        pointerX = event.clientX;
                        pointerY = event.clientY;
                        canvas.setPointerCapture(event.pointerId);
                    });
                    canvas.addEventListener('pointermove', event => {
                        if (!dragging) return;
                        offsetX += event.clientX - pointerX;
                        offsetY += event.clientY - pointerY;
                        pointerX = event.clientX;
                        pointerY = event.clientY;
                        drawCropPreview();
                    });
                    const endDrag = () => { dragging = false; };
                    canvas.addEventListener('pointerup', endDrag);
                    canvas.addEventListener('pointercancel', endDrag);

                    closeButton.addEventListener('click', () => { if (!saving) dialog.close(); });
                    cancelButton.addEventListener('click', () => { if (!saving) dialog.close(); });
                    dialog.addEventListener('click', event => { if (event.target === dialog && !saving) dialog.close(); });
                    dialog.addEventListener('cancel', event => { if (saving) event.preventDefault(); });
                    dialog.addEventListener('close', clearCropSession);

                    saveButton.addEventListener('click', async () => {
                        if (!originalFile || saving) return;
                        saving = true;
                        saveButton.disabled = true;
                        saveButton.textContent = 'Saving…';
                        cropError.textContent = '';
                        try {
                            const croppedFile = await exportCrop();
                            const body = new FormData(uploadForm);
                            body.set('profile_picture', croppedFile);
                            const response = await fetch(uploadForm.action, {method: 'POST', body, credentials: 'same-origin', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                            const result = await response.json().catch(() => ({}));
                            if (!response.ok) throw new Error(result.errors?.profile_picture?.[0] || result.message || 'The profile picture could not be saved. Please try again.');
                            if (!result.url) {
                                dialog.close();
                                window.location.reload();
                                return;
                            }
                            setAvatarImage(result.url);
                            removeForm.hidden = false;
                            setProfileStatus(result.message || 'Profile picture updated.');
                            dialog.close();
                        } catch (error) {
                            saving = false;
                            saveButton.disabled = false;
                            saveButton.innerHTML = '<i class="bi bi-check2 me-1" aria-hidden="true"></i>Save';
                            cropError.textContent = error.message || 'The profile picture could not be saved. Please try again.';
                        }
                    });

                    removeForm.addEventListener('submit', async event => {
                        event.preventDefault();
                        if (!window.confirm('Remove your profile picture?')) return;
                        const buttonText = removeButton.textContent;
                        removeButton.disabled = true;
                        removeButton.textContent = 'Removing…';
                        try {
                            const response = await fetch(removeForm.action, {method: 'POST', body: new FormData(removeForm), credentials: 'same-origin', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
                            const result = await response.json().catch(() => ({}));
                            if (!response.ok) throw new Error(result.message || 'The profile picture could not be removed. Please try again.');
                            if (!Object.prototype.hasOwnProperty.call(result, 'url')) {
                                window.location.reload();
                                return;
                            }
                            setAvatarImage(null);
                            removeForm.hidden = true;
                            setProfileStatus(result.message || 'Profile picture removed.');
                        } catch (error) {
                            setProfileStatus(error.message || 'The profile picture could not be removed. Please try again.', true);
                        } finally {
                            removeButton.disabled = false;
                            removeButton.textContent = buttonText;
                        }
                    });

                    window.addEventListener('resize', () => { if (dialog.open) drawCropPreview(); });
                })();
            </script>
        @endpush
    @else
    <div class="glass profile-hero mb-3">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="profile-avatar"><span>{{ $initials ?: 'U' }}</span>@if($profile->profile_picture_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profile->profile_picture_path) }}" alt="" aria-hidden="true" onerror="this.remove()">@endif</div>
            <div class="flex-grow-1">
                <div class="muted small">{{ $isOwnProfile ? 'My Profile' : 'Agent Profile' }}</div>
                <h2 class="page-title mt-1">{{ $profile->name }}</h2>
                <div class="profile-meta">
                    <span class="profile-chip"><i class="bi bi-person-badge"></i>{{ ucfirst($profile->role) }}</span>
                    <span class="status-pill status-{{ $profile->status ?? 'active' }}">{{ $profile->status ?? 'active' }}</span>
                    @if ($categoryName)<span class="profile-chip"><i class="bi bi-tag"></i>{{ $categoryName }}</span>@endif
                    @if ($consultantName)<span class="profile-chip"><i class="bi bi-headset"></i>{{ $consultantName }}</span>@endif
                    <span class="profile-chip"><i class="bi bi-envelope"></i>{{ $profile->email }}</span>
                </div>
            </div>
            @if (! $editable)
                <span class="profile-chip"><i class="bi bi-eye"></i>Read only</span>
            @endif
        </div>
    </div>

    @if($isOwnProfile)
        <div class="glass profile-form-card mt-3">
            <div class="page-header mb-3"><div><h3 class="section-title mb-1">Profile Picture</h3><p class="page-subtitle">Upload a JPG, PNG or WEBP image up to 5 MB.</p></div></div>
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <div class="profile-avatar" id="profile-picture-current"><span>{{ $initials ?: 'U' }}</span>@if($profile->profile_picture_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($profile->profile_picture_path) }}" alt="" aria-hidden="true" onerror="this.remove()">@endif</div>
                <img id="profile-picture-preview" class="profile-picture-preview d-none" alt="Selected profile picture preview">
                <span class="muted small">Your initials appear when no picture is saved.</span>
            </div>
            <form method="POST" action="{{ route('profile.picture.store') }}" enctype="multipart/form-data" class="d-flex flex-wrap align-items-end gap-2">
                @csrf
                <div class="flex-grow-1" style="min-width:min(100%,260px)">
                    <label class="form-label" for="profile_picture">Choose profile picture</label>
                    <input class="form-control" type="file" id="profile_picture" name="profile_picture" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" aria-label="Choose profile picture" required>
                </div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-upload me-1"></i> Save Picture</button>
            </form>
            @if($profile->profile_picture_path)
                <form method="POST" action="{{ route('profile.picture.destroy') }}" class="mt-2" onsubmit="return confirm('Remove your profile picture?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove current profile picture"><i class="bi bi-trash me-1" aria-hidden="true"></i> Remove picture</button></form>
            @endif
        </div>
        @push('scripts')
            <script>
                document.getElementById('profile_picture')?.addEventListener('change', function () {
                    const preview = document.getElementById('profile-picture-preview');
                    const file = this.files?.[0];
                    if (!file) { preview.removeAttribute('src'); preview.classList.add('d-none'); return; }
                    const allowed = ['image/jpeg', 'image/png', 'image/webp'];
                    if (!allowed.includes(file.type) || file.size > 5 * 1024 * 1024) { this.value = ''; preview.removeAttribute('src'); preview.classList.add('d-none'); return; }
                    preview.src = URL.createObjectURL(file); preview.classList.remove('d-none');
                });
            </script>
        @endpush
    @endif

    <div class="glass profile-form-card">
        <div class="page-header mb-3">
            <div><h3 class="section-title mb-1">Profile Information</h3><p class="page-subtitle">Keep contact and account details accurate for operations and reporting.</p></div>
        </div>

        @if ($editable)
            <form method="POST" action="{{ $isOwnProfile ? route('profile.update') : route('admin.profiles.update', $profile->id) }}">
                @csrf @method('PUT')
        @endif

        <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="name">Name</label><input id="name" class="form-control" name="name" value="{{ old('name', $profile->name) }}" maxlength="100" required @readonly(!$editable)></div>
            <div class="col-md-6"><label class="form-label" for="email">Email</label><input id="email" class="form-control" name="email" type="email" value="{{ old('email', $profile->email) }}" required @readonly(!$editable)></div>
            <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input id="phone" class="form-control" name="phone" value="{{ old('phone', $profile->phone) }}" maxlength="30" @readonly(!$editable)></div>
            @if(auth()->user()->role === 'admin' && $profile->role === 'agent')
                <div class="col-md-6"><label class="form-label" for="agent_category_id">Agent Category</label><select class="form-select" name="agent_category_id" id="agent_category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('agent_category_id', $profile->agent_category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label" for="consultant_id">Consultant</label><select class="form-select" name="consultant_id" id="consultant_id"><option value="">Not assigned</option>@foreach($consultants as $consultant)<option value="{{ $consultant->id }}" @selected(old('consultant_id', $profile->consultant_id) == $consultant->id)>{{ $consultant->name }}</option>@endforeach</select></div>
            @endif
        </div>

        @if($editable)
            <div class="mt-4 pt-3 border-top border-secondary border-opacity-25" id="password">
                <h3 class="section-title mb-1">Password & Security</h3>
                <p class="page-subtitle mb-3">Leave the new password fields blank unless you want to change the password.</p>
                <div class="row g-3">
                    @if($isOwnProfile)
                        <div class="col-lg-4"><label class="form-label" for="current_password">Current Password</label><input id="current_password" class="form-control" type="password" name="current_password" autocomplete="current-password"></div>
                    @endif
                    <div class="col-lg-4"><label class="form-label" for="password">New Password</label><input id="password" class="form-control" type="password" name="password" minlength="8" autocomplete="new-password"></div>
                    <div class="col-lg-4"><label class="form-label" for="password_confirmation">Confirm New Password</label><input id="password_confirmation" class="form-control" type="password" name="password_confirmation" minlength="8" autocomplete="new-password"></div>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-4"><button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i> Save Profile</button></div>
            </form>
        @endif
    </div>
    @endif

    @if(auth()->user()->role === 'admin' && $profile->role === 'agent')
        <div class="glass profile-form-card mt-3"><h3 class="section-title mb-3">Agent Category History</h3>
            @forelse($categoryHistory as $entry)
                <div class="d-flex flex-wrap justify-content-between gap-2 py-2 border-bottom border-secondary border-opacity-25"><div><strong>{{ $entry->from_name ?: 'No category' }} → {{ $entry->to_name ?: 'Deleted category' }}</strong><div class="muted small">{{ str_replace('_', ' ', ucfirst($entry->change_type)) }}@if($entry->changed_by_name) · by {{ $entry->changed_by_name }}@endif @if($entry->reason) · {{ $entry->reason }}@endif</div></div><span class="muted small">{{ \Carbon\Carbon::parse($entry->created_at)->format('d M Y, H:i') }}</span></div>
            @empty <div class="muted small">No category changes recorded yet.</div> @endforelse
        </div>
    @endif
</div>
@endsection
