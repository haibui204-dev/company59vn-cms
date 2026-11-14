<!-- 1. HERO BANNER & FLOATING STATS -->
<div class="card adm-card-flush adm-card-accent-navy">
    <div class="adm-panel-head">
        <div>
            <strong class="adm-panel-title"><i class="fa-solid fa-images"></i> 1. Khối Hero Banner & 4 Huy Hiệu Số Liệu Nổi Bật (Hero Stats)</strong>
            <p class="adm-panel-sub">Slide hình ảnh quân sự, công trình biểu tượng và 4 huy hiệu số liệu nổi bên phải hero.</p>
        </div>
        <label class="adm-inline-toggle">
            <input type="checkbox" name="home_section_hero_enable" value="1" {{ ($settings['home_section_hero_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
    <div class="p-125">
        <h4 class="adm-subhead">
            <i class="fa-solid fa-calculator"></i> Cấu hình 4 Huy hiệu số liệu góc phải Hero Banner (VI & EN)
        </h4>

        <div class="adm-grid-auto-240">
            <!-- Stat 1 -->
            <div class="adm-mini-card adm-mini-card--slate">
                <span class="badge badge-primary mb-05">Huy hiệu 1 (Kinh nghiệm)</span>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Con số hiển thị</label>
                    <input type="text" name="hero_stat_1_num" class="form-control" value="{{ $settings['hero_stat_1_num'] ?? '49' }}" placeholder="49">
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08">Đơn vị (VI)</label>
                        <input type="text" name="hero_stat_1_unit_vi" class="form-control" value="{{ $settings['hero_stat_1_unit_vi'] ?? 'Năm' }}" placeholder="Năm">
                    </div>
                    <div>
                        <label class="form-label fs-08">Đơn vị (EN)</label>
                        <input type="text" name="hero_stat_1_unit_en" class="form-control" value="{{ $settings['hero_stat_1_unit_en'] ?? 'Years' }}" placeholder="Years">
                    </div>
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Nhãn Tiếng Việt</label>
                    <input type="text" name="hero_stat_1_lbl_vi" class="form-control" value="{{ $settings['hero_stat_1_lbl_vi'] ?? 'Kinh nghiệm thi công' }}" placeholder="Kinh nghiệm thi công">
                </div>
                <div class="form-group mb-0">
                    <label class="form-label fs-08">Nhãn Tiếng Anh</label>
                    <input type="text" name="hero_stat_1_lbl_en" class="form-control" value="{{ $settings['hero_stat_1_lbl_en'] ?? 'Construction Experience' }}" placeholder="Construction Experience">
                </div>
            </div>

            <!-- Stat 2 -->
            <div class="adm-mini-card adm-mini-card--slate">
                <span class="badge badge-primary mb-05">Huy hiệu 2 (Diện tích sàn)</span>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Con số hiển thị</label>
                    <input type="text" name="hero_stat_2_num" class="form-control" value="{{ $settings['hero_stat_2_num'] ?? '450k+' }}" placeholder="450k+">
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08">Đơn vị (VI)</label>
                        <input type="text" name="hero_stat_2_unit_vi" class="form-control" value="{{ $settings['hero_stat_2_unit_vi'] ?? '' }}" placeholder="(tùy chọn)">
                    </div>
                    <div>
                        <label class="form-label fs-08">Đơn vị (EN)</label>
                        <input type="text" name="hero_stat_2_unit_en" class="form-control" value="{{ $settings['hero_stat_2_unit_en'] ?? '' }}" placeholder="(optional)">
                    </div>
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Nhãn Tiếng Việt</label>
                    <input type="text" name="hero_stat_2_lbl_vi" class="form-control" value="{{ $settings['hero_stat_2_lbl_vi'] ?? 'm² Sàn hoàn thành' }}" placeholder="m² Sàn hoàn thành">
                </div>
                <div class="form-group mb-0">
                    <label class="form-label fs-08">Nhãn Tiếng Anh</label>
                    <input type="text" name="hero_stat_2_lbl_en" class="form-control" value="{{ $settings['hero_stat_2_lbl_en'] ?? 'm² Completed Floor' }}" placeholder="m² Completed Floor">
                </div>
            </div>

            <!-- Stat 3 -->
            <div class="adm-mini-card adm-mini-card--slate">
                <span class="badge badge-primary mb-05">Huy hiệu 3 (Tiến độ)</span>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Con số hiển thị</label>
                    <input type="text" name="hero_stat_3_num" class="form-control" value="{{ $settings['hero_stat_3_num'] ?? '100%' }}" placeholder="100%">
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08">Đơn vị (VI)</label>
                        <input type="text" name="hero_stat_3_unit_vi" class="form-control" value="{{ $settings['hero_stat_3_unit_vi'] ?? '' }}" placeholder="(tùy chọn)">
                    </div>
                    <div>
                        <label class="form-label fs-08">Đơn vị (EN)</label>
                        <input type="text" name="hero_stat_3_unit_en" class="form-control" value="{{ $settings['hero_stat_3_unit_en'] ?? '' }}" placeholder="(optional)">
                    </div>
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Nhãn Tiếng Việt</label>
                    <input type="text" name="hero_stat_3_lbl_vi" class="form-control" value="{{ $settings['hero_stat_3_lbl_vi'] ?? 'Đúng & Vượt tiến độ' }}" placeholder="Đúng & Vượt tiến độ">
                </div>
                <div class="form-group mb-0">
                    <label class="form-label fs-08">Nhãn Tiếng Anh</label>
                    <input type="text" name="hero_stat_3_lbl_en" class="form-control" value="{{ $settings['hero_stat_3_lbl_en'] ?? 'On & Ahead of Schedule' }}" placeholder="On & Ahead of Schedule">
                </div>
            </div>

            <!-- Stat 4 -->
            <div class="adm-mini-card adm-mini-card--slate">
                <span class="badge badge-primary mb-05">Huy hiệu 4 (An toàn HSE)</span>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Con số hiển thị</label>
                    <input type="text" name="hero_stat_4_num" class="form-control" value="{{ $settings['hero_stat_4_num'] ?? '0' }}" placeholder="0">
                </div>
                <div class="grid grid-2 gap-05 mb-05">
                    <div>
                        <label class="form-label fs-08">Đơn vị (VI)</label>
                        <input type="text" name="hero_stat_4_unit_vi" class="form-control" value="{{ $settings['hero_stat_4_unit_vi'] ?? 'Sự cố' }}" placeholder="Sự cố">
                    </div>
                    <div>
                        <label class="form-label fs-08">Đơn vị (EN)</label>
                        <input type="text" name="hero_stat_4_unit_en" class="form-control" value="{{ $settings['hero_stat_4_unit_en'] ?? 'Incidents' }}" placeholder="Incidents">
                    </div>
                </div>
                <div class="form-group mb-05">
                    <label class="form-label fs-08">Nhãn Tiếng Việt</label>
                    <input type="text" name="hero_stat_4_lbl_vi" class="form-control" value="{{ $settings['hero_stat_4_lbl_vi'] ?? 'An toàn lao động HSE' }}" placeholder="An toàn lao động HSE">
                </div>
                <div class="form-group mb-0">
                    <label class="form-label fs-08">Nhãn Tiếng Anh</label>
                    <input type="text" name="hero_stat_4_lbl_en" class="form-control" value="{{ $settings['hero_stat_4_lbl_en'] ?? 'HSE Workplace Safety' }}" placeholder="HSE Workplace Safety">
                </div>
            </div>
        </div>
    </div>
</div>
