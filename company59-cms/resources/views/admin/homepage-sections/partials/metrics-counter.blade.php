<!-- 2. METRICS COUNTER / BÁO CÁO NĂNG LỰC -->
<div class="card" style="margin-bottom: 0; border-left: 4px solid var(--orange-accent); box-shadow: var(--shadow-sm);">
    <div style="padding: 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
        <div>
            <strong style="font-size: 1.05rem; color: var(--blue-primary);"><i class="fa-solid fa-chart-line"></i> 2. Khối Báo Cáo Năng Lực — Số Liệu Thực Tế (Evidence-based Metrics Cards)</strong>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.2rem;">Tiêu đề khối và 4 thẻ báo cáo diện tích, tiến độ, an toàn HSE và ngân sách.</p>
        </div>
        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; cursor: pointer;">
            <input type="checkbox" name="home_section_metrics_enable" value="1" {{ ($settings['home_section_metrics_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
    <div style="padding: 1.25rem;">
        <!-- Section Headers -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem; background: #fff8f5; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #fed7aa;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Phụ đề khối (Subtitle VI)</label>
                <input type="text" name="evidence_section_subtitle_vi" class="form-control" value="{{ $settings['evidence_section_subtitle_vi'] ?? 'Minh Bạch Năng Lực' }}" placeholder="Minh Bạch Năng Lực">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Phụ đề khối (Subtitle EN)</label>
                <input type="text" name="evidence_section_subtitle_en" class="form-control" value="{{ $settings['evidence_section_subtitle_en'] ?? 'Capacity Transparency' }}" placeholder="Capacity Transparency">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Tiêu đề chính (Title VI)</label>
                <input type="text" name="evidence_section_title_vi" class="form-control" value="{{ \App\Services\HtmlSanitizerService::sectionTitleInput($settings['evidence_section_title_vi'] ?? 'BÁO CÁO NĂNG LỰC — <span>SỐ LIỆU THỰC TẾ</span>') }}">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Tiêu đề chính (Title EN)</label>
                <input type="text" name="evidence_section_title_en" class="form-control" value="{{ \App\Services\HtmlSanitizerService::sectionTitleInput($settings['evidence_section_title_en'] ?? 'CAPACITY REPORT — <span>FACTUAL METRICS</span>') }}">
            </div>
        </div>

        <!-- 4 Evidence Cards Grid -->
        <h4 style="font-size: 0.95rem; color: #0b2545; margin-bottom: 1rem; border-bottom: 1px dashed #cbd5e1; padding-bottom: 0.4rem;">
            <i class="fa-solid fa-id-card-clip"></i> Cấu hình chi tiết 4 Thẻ năng lực (Cards)
        </h4>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
            <!-- Card 1 -->
            <div style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span class="badge badge-success">Thẻ 1 (Diện tích sàn)</span>
                    <input type="text" name="stat_1_icon" class="form-control" style="width: 140px; font-size: 0.8rem;" value="{{ $settings['stat_1_icon'] ?? 'fa-solid fa-ruler-combined' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Con số / Giá trị</label>
                    <input type="text" name="stat_1_val" class="form-control" value="{{ $settings['stat_1_val'] ?? '450,000 m²' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Tiêu đề (VI)</label>
                    <input type="text" name="stat_1_title_vi" class="form-control" value="{{ $settings['stat_1_title_vi'] ?? 'Tổng diện tích sàn đã thi công' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Tiêu đề (EN)</label>
                    <input type="text" name="stat_1_title_en" class="form-control" value="{{ $settings['stat_1_title_en'] ?? 'Total Floor Area Constructed' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Mô tả chi tiết (VI)</label>
                    <textarea name="stat_1_desc_vi" class="form-control" rows="2" style="font-size: 0.85rem;">{{ $settings['stat_1_desc_vi'] ?? 'Bao gồm các sở chỉ huy, trung tâm điều hành quốc phòng, hạ tầng KCN và nhà xưởng hiện đại.' }}</textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Mô tả chi tiết (EN)</label>
                    <textarea name="stat_1_desc_en" class="form-control" rows="2" style="font-size: 0.85rem;">{{ $settings['stat_1_desc_en'] ?? 'Including command headquarters, national defense operations centers, industrial park infrastructure and modern workshops.' }}</textarea>
                </div>
            </div>

            <!-- Card 2 -->
            <div style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span class="badge badge-success">Thẻ 2 (Tiến độ hợp đồng)</span>
                    <input type="text" name="stat_2_icon" class="form-control" style="width: 140px; font-size: 0.8rem;" value="{{ $settings['stat_2_icon'] ?? 'fa-solid fa-clock-rotate-left' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Con số / Giá trị</label>
                    <input type="text" name="stat_2_val" class="form-control" value="{{ $settings['stat_2_val'] ?? '100%' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Tiêu đề (VI)</label>
                    <input type="text" name="stat_2_title_vi" class="form-control" value="{{ $settings['stat_2_title_vi'] ?? 'Đúng & vượt tiến độ hợp đồng' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Tiêu đề (EN)</label>
                    <input type="text" name="stat_2_title_en" class="form-control" value="{{ $settings['stat_2_title_en'] ?? 'On-Time Contract Completion' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Mô tả chi tiết (VI)</label>
                    <textarea name="stat_2_desc_vi" class="form-control" rows="2" style="font-size: 0.85rem;">{{ $settings['stat_2_desc_vi'] ?? 'Tất cả các công trình đều bàn giao đúng hoặc trước thời hạn cam kết với chất lượng kiểm định tốt nhất.' }}</textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Mô tả chi tiết (EN)</label>
                    <textarea name="stat_2_desc_en" class="form-control" rows="2" style="font-size: 0.85rem;">{{ $settings['stat_2_desc_en'] ?? 'All projects handed over on or ahead of committed schedule with the highest accredited quality standards.' }}</textarea>
                </div>
            </div>

            <!-- Card 3 -->
            <div style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span class="badge badge-success">Thẻ 3 (An toàn HSE)</span>
                    <input type="text" name="stat_3_icon" class="form-control" style="width: 140px; font-size: 0.8rem;" value="{{ $settings['stat_3_icon'] ?? 'fa-solid fa-shield-virus' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Con số / Giá trị</label>
                    <input type="text" name="stat_3_val" class="form-control" value="{{ $settings['stat_3_val'] ?? '0 Sự Cố' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Tiêu đề (VI)</label>
                    <input type="text" name="stat_3_title_vi" class="form-control" value="{{ $settings['stat_3_title_vi'] ?? 'An toàn lao động HSE tuyệt đối' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Tiêu đề (EN)</label>
                    <input type="text" name="stat_3_title_en" class="form-control" value="{{ $settings['stat_3_title_en'] ?? 'Zero HSE Safety Incidents' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Mô tả chi tiết (VI)</label>
                    <textarea name="stat_3_desc_vi" class="form-control" rows="2" style="font-size: 0.85rem;">{{ $settings['stat_3_desc_vi'] ?? 'Áp dụng nghiêm ngặt quy trình quản lý ISO 45001:2018 và bảo hộ lao động tiêu chuẩn Quân đội.' }}</textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Mô tả chi tiết (EN)</label>
                    <textarea name="stat_3_desc_en" class="form-control" rows="2" style="font-size: 0.85rem;">{{ $settings['stat_3_desc_en'] ?? 'Strict implementation of ISO 45001:2018 management procedures and Military occupational safety standards.' }}</textarea>
                </div>
            </div>

            <!-- Card 4 -->
            <div style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span class="badge badge-success">Thẻ 4 (Ngân sách)</span>
                    <input type="text" name="stat_4_icon" class="form-control" style="width: 140px; font-size: 0.8rem;" value="{{ $settings['stat_4_icon'] ?? 'fa-solid fa-file-invoice-dollar' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Con số / Giá trị</label>
                    <input type="text" name="stat_4_val" class="form-control" value="{{ $settings['stat_4_val'] ?? '99.8%' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Tiêu đề (VI)</label>
                    <input type="text" name="stat_4_title_vi" class="form-control" value="{{ $settings['stat_4_title_vi'] ?? 'Tuân thủ ngân sách phê duyệt' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Tiêu đề (EN)</label>
                    <input type="text" name="stat_4_title_en" class="form-control" value="{{ $settings['stat_4_title_en'] ?? 'Budget Variance Accuracy' }}">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Mô tả chi tiết (VI)</label>
                    <textarea name="stat_4_desc_vi" class="form-control" rows="2" style="font-size: 0.85rem;">{{ $settings['stat_4_desc_vi'] ?? 'Quản lý chi phí chặt chẽ, minh bạch tài chính và không phát sinh chi phí ngoài dự toán ban đầu.' }}</textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Mô tả chi tiết (EN)</label>
                    <textarea name="stat_4_desc_en" class="form-control" rows="2" style="font-size: 0.85rem;">{{ $settings['stat_4_desc_en'] ?? 'Rigorous cost management, financial transparency, and zero unaccounted expenditures outside initial estimates.' }}</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
