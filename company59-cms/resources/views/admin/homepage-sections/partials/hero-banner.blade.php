<!-- 1. HERO BANNER & FLOATING STATS -->
<div class="card" style="margin-bottom: 0; border-left: 4px solid var(--blue-primary); box-shadow: var(--shadow-sm);">
    <div style="padding: 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
        <div>
            <strong style="font-size: 1.05rem; color: var(--blue-primary);"><i class="fa-solid fa-images"></i> 1. Khối Hero Banner & 4 Huy Hiệu Số Liệu Nổi Bật (Hero Stats)</strong>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.2rem;">Slide hình ảnh quân sự, công trình biểu tượng và 4 huy hiệu số liệu nổi bên phải hero.</p>
        </div>
        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; cursor: pointer;">
            <input type="checkbox" name="home_section_hero_enable" value="1" {{ ($settings['home_section_hero_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
    <div style="padding: 1.25rem;">
        <h4 style="font-size: 0.95rem; color: #0b2545; margin-bottom: 1rem; border-bottom: 1px dashed #cbd5e1; padding-bottom: 0.4rem;">
            <i class="fa-solid fa-calculator"></i> Cấu hình 4 Huy hiệu số liệu góc phải Hero Banner (VI & EN)
        </h4>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem;">
            <!-- Stat 1 -->
            <div style="background: #f1f5f9; padding: 0.85rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <span class="badge badge-primary" style="margin-bottom: 0.5rem;">Huy hiệu 1 (Kinh nghiệm)</span>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Con số hiển thị</label>
                    <input type="text" name="hero_stat_1_num" class="form-control" value="{{ $settings['hero_stat_1_num'] ?? '49' }}" placeholder="49">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Đơn vị (VI)</label>
                        <input type="text" name="hero_stat_1_unit_vi" class="form-control" value="{{ $settings['hero_stat_1_unit_vi'] ?? 'Năm' }}" placeholder="Năm">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Đơn vị (EN)</label>
                        <input type="text" name="hero_stat_1_unit_en" class="form-control" value="{{ $settings['hero_stat_1_unit_en'] ?? 'Years' }}" placeholder="Years">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Nhãn Tiếng Việt</label>
                    <input type="text" name="hero_stat_1_lbl_vi" class="form-control" value="{{ $settings['hero_stat_1_lbl_vi'] ?? 'Kinh nghiệm thi công' }}" placeholder="Kinh nghiệm thi công">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Nhãn Tiếng Anh</label>
                    <input type="text" name="hero_stat_1_lbl_en" class="form-control" value="{{ $settings['hero_stat_1_lbl_en'] ?? 'Construction Experience' }}" placeholder="Construction Experience">
                </div>
            </div>

            <!-- Stat 2 -->
            <div style="background: #f1f5f9; padding: 0.85rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <span class="badge badge-primary" style="margin-bottom: 0.5rem;">Huy hiệu 2 (Diện tích sàn)</span>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Con số hiển thị</label>
                    <input type="text" name="hero_stat_2_num" class="form-control" value="{{ $settings['hero_stat_2_num'] ?? '450k+' }}" placeholder="450k+">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Đơn vị (VI)</label>
                        <input type="text" name="hero_stat_2_unit_vi" class="form-control" value="{{ $settings['hero_stat_2_unit_vi'] ?? '' }}" placeholder="(tùy chọn)">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Đơn vị (EN)</label>
                        <input type="text" name="hero_stat_2_unit_en" class="form-control" value="{{ $settings['hero_stat_2_unit_en'] ?? '' }}" placeholder="(optional)">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Nhãn Tiếng Việt</label>
                    <input type="text" name="hero_stat_2_lbl_vi" class="form-control" value="{{ $settings['hero_stat_2_lbl_vi'] ?? 'm² Sàn hoàn thành' }}" placeholder="m² Sàn hoàn thành">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Nhãn Tiếng Anh</label>
                    <input type="text" name="hero_stat_2_lbl_en" class="form-control" value="{{ $settings['hero_stat_2_lbl_en'] ?? 'm² Completed Floor' }}" placeholder="m² Completed Floor">
                </div>
            </div>

            <!-- Stat 3 -->
            <div style="background: #f1f5f9; padding: 0.85rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <span class="badge badge-primary" style="margin-bottom: 0.5rem;">Huy hiệu 3 (Tiến độ)</span>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Con số hiển thị</label>
                    <input type="text" name="hero_stat_3_num" class="form-control" value="{{ $settings['hero_stat_3_num'] ?? '100%' }}" placeholder="100%">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Đơn vị (VI)</label>
                        <input type="text" name="hero_stat_3_unit_vi" class="form-control" value="{{ $settings['hero_stat_3_unit_vi'] ?? '' }}" placeholder="(tùy chọn)">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Đơn vị (EN)</label>
                        <input type="text" name="hero_stat_3_unit_en" class="form-control" value="{{ $settings['hero_stat_3_unit_en'] ?? '' }}" placeholder="(optional)">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Nhãn Tiếng Việt</label>
                    <input type="text" name="hero_stat_3_lbl_vi" class="form-control" value="{{ $settings['hero_stat_3_lbl_vi'] ?? 'Đúng & Vượt tiến độ' }}" placeholder="Đúng & Vượt tiến độ">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Nhãn Tiếng Anh</label>
                    <input type="text" name="hero_stat_3_lbl_en" class="form-control" value="{{ $settings['hero_stat_3_lbl_en'] ?? 'On & Ahead of Schedule' }}" placeholder="On & Ahead of Schedule">
                </div>
            </div>

            <!-- Stat 4 -->
            <div style="background: #f1f5f9; padding: 0.85rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <span class="badge badge-primary" style="margin-bottom: 0.5rem;">Huy hiệu 4 (An toàn HSE)</span>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Con số hiển thị</label>
                    <input type="text" name="hero_stat_4_num" class="form-control" value="{{ $settings['hero_stat_4_num'] ?? '0' }}" placeholder="0">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Đơn vị (VI)</label>
                        <input type="text" name="hero_stat_4_unit_vi" class="form-control" value="{{ $settings['hero_stat_4_unit_vi'] ?? 'Sự cố' }}" placeholder="Sự cố">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Đơn vị (EN)</label>
                        <input type="text" name="hero_stat_4_unit_en" class="form-control" value="{{ $settings['hero_stat_4_unit_en'] ?? 'Incidents' }}" placeholder="Incidents">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Nhãn Tiếng Việt</label>
                    <input type="text" name="hero_stat_4_lbl_vi" class="form-control" value="{{ $settings['hero_stat_4_lbl_vi'] ?? 'An toàn lao động HSE' }}" placeholder="An toàn lao động HSE">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Nhãn Tiếng Anh</label>
                    <input type="text" name="hero_stat_4_lbl_en" class="form-control" value="{{ $settings['hero_stat_4_lbl_en'] ?? 'HSE Workplace Safety' }}" placeholder="HSE Workplace Safety">
                </div>
            </div>
        </div>
    </div>
</div>
