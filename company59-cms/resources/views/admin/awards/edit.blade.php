@extends('admin.layouts.admin')

@section('title', 'Chỉnh sửa Huân chương & Giải thưởng')

@section('content')
<div class="card">
    <div class="card-header" style="justify-content: space-between;">
        <h3 class="card-title"><i class="fa-solid fa-medal"></i> Chỉnh sửa Huân chương / Giải thưởng</h3>
        <a href="{{ route('admin.awards.index') }}" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
    <div class="card-body">
        @if($errors->any())
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-left: 1.25rem;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.awards.update', $award->id) }}" method="POST">
            @csrf
            @method('PUT')

            <!-- DUAL LANGUAGE TABS -->
            <div style="display: flex; gap: 0.5rem; border-bottom: 2px solid #e2e8f0; margin-bottom: 1.5rem;">
                <button type="button" class="tab-btn active" onclick="switchLangTab('vi')" id="tab-btn-vi" style="padding: 0.6rem 1.2rem; font-weight: 700; border: none; background: #0b2545; color: #fff; border-radius: 6px 6px 0 0; cursor: pointer;">
                    <i class="fa-solid fa-flag"></i> Tiếng Việt (Mặc định)
                </button>
                <button type="button" class="tab-btn" onclick="switchLangTab('en')" id="tab-btn-en" style="padding: 0.6rem 1.2rem; font-weight: 700; border: none; background: #e2e8f0; color: #475569; border-radius: 6px 6px 0 0; cursor: pointer;">
                    <i class="fa-solid fa-globe"></i> English (Tiếng Anh)
                </button>
            </div>

            <!-- VIETNAMESE TAB -->
            <div id="tab-content-vi">
                <div class="form-group">
                    <label class="form-label" style="font-weight: 700;">Tên Huân chương / Giải thưởng (Tiếng Việt) <span style="color: red;">*</span></label>
                    <input type="text" name="title_vi" class="form-control" value="{{ old('title_vi', $transVi->title ?? '') }}" required>
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 700;">Mô tả / Ý nghĩa (Tiếng Việt)</label>
                    <textarea name="description_vi" class="form-control" rows="4">{{ old('description_vi', $transVi->description ?? '') }}</textarea>
                </div>
            </div>

            <!-- ENGLISH TAB -->
            <div id="tab-content-en" style="display: none;">
                <div class="form-group">
                    <label class="form-label" style="font-weight: 700;">Tên Huân chương / Giải thưởng (English) <span style="color: red;">*</span></label>
                    <input type="text" name="title_en" class="form-control" value="{{ old('title_en', $transEn->title ?? '') }}" placeholder="e.g. First-Class Labor Order" required>
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 700;">Mô tả / Ý nghĩa (English)</label>
                    <textarea name="description_en" class="form-control" rows="4">{{ old('description_en', $transEn->description ?? '') }}</textarea>
                </div>
            </div>

            <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 1.5rem 0;">

            <!-- GENERAL METRICS -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.25rem;">
                <div class="form-group">
                    <label class="form-label" style="font-weight: 700;">Cơ quan / Cấp trao tặng</label>
                    <input type="text" name="awarding_body" class="form-control" value="{{ old('awarding_body', $award->awarding_body) }}">
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 700;">Năm trao tặng</label>
                    <input type="number" name="year_awarded" class="form-control" value="{{ old('year_awarded', $award->year_awarded) }}" min="1950" max="2100">
                </div>

                <div class="form-group">
                    <label class="form-label" style="font-weight: 700;">Thứ tự hiển thị</label>
                    <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $award->sort_order) }}">
                </div>
            </div>

            <!-- BADGE IMAGE -->
            <div style="margin-top: 1rem;">
                @include('admin.components.image-uploader', [
                    'fieldName' => 'badge_image',
                    'label' => 'Hình ảnh Huy hiệu / Huân chương',
                    'currentImage' => $award->badge_image,
                    'required' => false,
                    'module' => 'awards',
                    'maxWidth' => 600,
                    'helpText' => 'Hình ảnh trong suốt (PNG/WebP) hiển thị sắc nét nhất.'
                ])
            </div>

            <div style="display: flex; gap: 2rem; margin-top: 1.5rem;">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600;">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $award->is_featured) ? 'checked' : '' }}>
                    <i class="fa-solid fa-star" style="color: #f59e0b;"></i> Đánh dấu Huân chương tiêu biểu (Hiển thị trang chủ)
                </label>

                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $award->is_active) ? 'checked' : '' }}>
                    <i class="fa-solid fa-eye" style="color: #10b981;"></i> Kích hoạt hiển thị công khai
                </label>
            </div>

            <div style="margin-top: 2rem; text-align: right;">
                <button type="submit" class="btn btn-primary" style="padding: 0.6rem 2rem; font-size: 1rem;"><i class="fa-solid fa-save"></i> Cập nhật Huân chương</button>
            </div>
        </form>
    </div>
</div>

<script>
function switchLangTab(lang) {
    document.getElementById('tab-content-vi').style.display = (lang === 'vi') ? 'block' : 'none';
    document.getElementById('tab-content-en').style.display = (lang === 'en') ? 'block' : 'none';
    
    document.getElementById('tab-btn-vi').style.background = (lang === 'vi') ? '#0b2545' : '#e2e8f0';
    document.getElementById('tab-btn-vi').style.color = (lang === 'vi') ? '#fff' : '#475569';
    
    document.getElementById('tab-btn-en').style.background = (lang === 'en') ? '#0b2545' : '#e2e8f0';
    document.getElementById('tab-btn-en').style.color = (lang === 'en') ? '#fff' : '#475569';
}
</script>
@endsection
