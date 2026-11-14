<!-- 5. DRONE 4K & VIDEO -->
<div class="card adm-card-flush adm-card-accent-purple">
    <div class="adm-panel-head">
        <div>
            <strong class="adm-panel-title"><i class="fa-solid fa-video"></i> 5. Khối Video Drone 4K Khảo sát Hiện trường & 3 Thẻ Tiến Độ KPI</strong>
            <p class="adm-panel-sub">Tiêu đề khối video và 3 thẻ chỉ số tiến độ, an toàn HSE và quản lý ngân sách bên phải video.</p>
        </div>
        <label class="adm-inline-toggle">
            <input type="checkbox" name="home_section_video_enable" value="1" {{ ($settings['home_section_video_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
    <div class="p-125">
        <!-- Section Headers -->
        <div class="adm-section-head adm-section-head--purple">
            <div class="form-group mb-0">
                <label class="form-label fw-700">Phụ đề khối (Subtitle VI)</label>
                <input type="text" name="video_section_subtitle_vi" class="form-control" value="{{ $settings['video_section_subtitle_vi'] ?? 'Trực Quan Hóa Thi Công' }}" placeholder="Trực Quan Hóa Thi Công">
            </div>
            <div class="form-group mb-0">
                <label class="form-label fw-700">Phụ đề khối (Subtitle EN)</label>
                <input type="text" name="video_section_subtitle_en" class="form-control" value="{{ $settings['video_section_subtitle_en'] ?? 'Visual Construction Monitoring' }}" placeholder="Visual Construction Monitoring">
            </div>
            <div class="form-group mb-0">
                <label class="form-label fw-700">Tiêu đề chính (Title VI)</label>
                <input type="text" name="video_section_title_vi" class="form-control" value="{{ \App\Services\HtmlSanitizerService::sectionTitleInput($settings['video_section_title_vi'] ?? 'DRONE 4K & TIMELAPSE — <span>GIÁM SÁT CÔNG TRƯỜNG</span>') }}">
            </div>
            <div class="form-group mb-0">
                <label class="form-label fw-700">Tiêu đề chính (Title EN)</label>
                <input type="text" name="video_section_title_en" class="form-control" value="{{ \App\Services\HtmlSanitizerService::sectionTitleInput($settings['video_section_title_en'] ?? 'DRONE 4K & TIMELAPSE — <span>SITE SURVEILLANCE</span>') }}">
            </div>
        </div>

        <!-- 3 KPI Cards Grid -->
        <h4 class="adm-subhead">
            <i class="fa-solid fa-bars-progress"></i> Cấu hình 3 Thẻ tiến độ KPI (Progress Stat Cards)
        </h4>

        <div class="adm-grid-auto-280">
            <!-- Card 1 -->
            <div class="adm-mini-card">
                <div class="adm-mini-head">
                    <span class="badge badge-primary">Thẻ 1 (Tiến độ dự án)</span>
                    <input type="text" name="video_stat_1_icon" class="form-control adm-icon-input" value="{{ $settings['video_stat_1_icon'] ?? 'fa-solid fa-list-check' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08 fw-700">Tiêu đề (VI)</label>
                    <input type="text" name="video_stat_1_title_vi" class="form-control" value="{{ $settings['video_stat_1_title_vi'] ?? 'Tiến Độ Dự Án Sở Chỉ Huy BQP' }}">
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Tiêu đề (EN)</label>
                    <input type="text" name="video_stat_1_title_en" class="form-control" value="{{ $settings['video_stat_1_title_en'] ?? 'MOD Command Center Project Progress' }}">
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08 fw-700">Con số hiển thị</label>
                        <input type="text" name="video_stat_1_val" class="form-control" value="{{ $settings['video_stat_1_val'] ?? '98.4%' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08 fw-700">Thanh % (0-100)</label>
                        <input type="number" step="0.1" min="0" max="100" name="video_stat_1_percent" class="form-control" value="{{ $settings['video_stat_1_percent'] ?? '98.4' }}">
                    </div>
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08">Ghi chú trái (VI)</label>
                        <input type="text" name="video_stat_1_meta_left_vi" class="form-control" value="{{ $settings['video_stat_1_meta_left_vi'] ?? 'Hoàn thiện kết cấu & nội thất' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08">Ghi chú trái (EN)</label>
                        <input type="text" name="video_stat_1_meta_left_en" class="form-control" value="{{ $settings['video_stat_1_meta_left_en'] ?? 'Structure & Interior Finishing' }}">
                    </div>
                </div>
                <div class="grid grid-2 gap-05 mb-0">
                    <div>
                        <label class="form-label fs-08">Ghi chú phải (VI)</label>
                        <input type="text" name="video_stat_1_meta_right_vi" class="form-control" value="{{ $settings['video_stat_1_meta_right_vi'] ?? 'Vượt 16 ngày' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08">Ghi chú phải (EN)</label>
                        <input type="text" name="video_stat_1_meta_right_en" class="form-control" value="{{ $settings['video_stat_1_meta_right_en'] ?? '16 Days Ahead' }}">
                    </div>
                </div>
            </div>

            <!-- Card 2 -->
            <div class="adm-mini-card">
                <div class="adm-mini-head">
                    <span class="badge badge-primary">Thẻ 2 (An toàn HSE)</span>
                    <input type="text" name="video_stat_2_icon" class="form-control adm-icon-input" value="{{ $settings['video_stat_2_icon'] ?? 'fa-solid fa-shield-heart' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08 fw-700">Tiêu đề (VI)</label>
                    <input type="text" name="video_stat_2_title_vi" class="form-control" value="{{ $settings['video_stat_2_title_vi'] ?? 'Chỉ Số An Toàn Lao Động (HSE)' }}">
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Tiêu đề (EN)</label>
                    <input type="text" name="video_stat_2_title_en" class="form-control" value="{{ $settings['video_stat_2_title_en'] ?? 'Occupational Safety Index (HSE)' }}">
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08 fw-700">Con số hiển thị</label>
                        <input type="text" name="video_stat_2_val" class="form-control" value="{{ $settings['video_stat_2_val'] ?? '100%' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08 fw-700">Thanh % (0-100)</label>
                        <input type="number" step="0.1" min="0" max="100" name="video_stat_2_percent" class="form-control" value="{{ $settings['video_stat_2_percent'] ?? '100' }}">
                    </div>
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08">Ghi chú trái (VI)</label>
                        <input type="text" name="video_stat_2_meta_left_vi" class="form-control" value="{{ $settings['video_stat_2_meta_left_vi'] ?? '360,000+ Giờ làm việc an toàn' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08">Ghi chú trái (EN)</label>
                        <input type="text" name="video_stat_2_meta_left_en" class="form-control" value="{{ $settings['video_stat_2_meta_left_en'] ?? '360,000+ Safe Working Hours' }}">
                    </div>
                </div>
                <div class="grid grid-2 gap-05 mb-0">
                    <div>
                        <label class="form-label fs-08">Ghi chú phải (VI)</label>
                        <input type="text" name="video_stat_2_meta_right_vi" class="form-control" value="{{ $settings['video_stat_2_meta_right_vi'] ?? '0 Sự cố' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08">Ghi chú phải (EN)</label>
                        <input type="text" name="video_stat_2_meta_right_en" class="form-control" value="{{ $settings['video_stat_2_meta_right_en'] ?? '0 Incidents' }}">
                    </div>
                </div>
            </div>

            <!-- Card 3 -->
            <div class="adm-mini-card">
                <div class="adm-mini-head">
                    <span class="badge badge-primary">Thẻ 3 (Quản lý ngân sách)</span>
                    <input type="text" name="video_stat_3_icon" class="form-control adm-icon-input" value="{{ $settings['video_stat_3_icon'] ?? 'fa-solid fa-coins' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08 fw-700">Tiêu đề (VI)</label>
                    <input type="text" name="video_stat_3_title_vi" class="form-control" value="{{ $settings['video_stat_3_title_vi'] ?? 'Quản Lý Ngân Sách Định Mức' }}">
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Tiêu đề (EN)</label>
                    <input type="text" name="video_stat_3_title_en" class="form-control" value="{{ $settings['video_stat_3_title_en'] ?? 'Normative Budget Management' }}">
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08 fw-700">Con số hiển thị</label>
                        <input type="text" name="video_stat_3_val" class="form-control" value="{{ $settings['video_stat_3_val'] ?? '99.8%' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08 fw-700">Thanh % (0-100)</label>
                        <input type="number" step="0.1" min="0" max="100" name="video_stat_3_percent" class="form-control" value="{{ $settings['video_stat_3_percent'] ?? '99.8' }}">
                    </div>
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08">Ghi chú trái (VI)</label>
                        <input type="text" name="video_stat_3_meta_left_vi" class="form-control" value="{{ $settings['video_stat_3_meta_left_vi'] ?? 'Chuẩn kiểm toán BQP' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08">Ghi chú trái (EN)</label>
                        <input type="text" name="video_stat_3_meta_left_en" class="form-control" value="{{ $settings['video_stat_3_meta_left_en'] ?? 'MOD Audited Standard' }}">
                    </div>
                </div>
                <div class="grid grid-2 gap-05 mb-0">
                    <div>
                        <label class="form-label fs-08">Ghi chú phải (VI)</label>
                        <input type="text" name="video_stat_3_meta_right_vi" class="form-control" value="{{ $settings['video_stat_3_meta_right_vi'] ?? 'Đúng ngân sách' }}">
                    </div>
                    <div>
                        <label class="form-label fs-08">Ghi chú phải (EN)</label>
                        <input type="text" name="video_stat_3_meta_right_en" class="form-control" value="{{ $settings['video_stat_3_meta_right_en'] ?? 'On Budget' }}">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
