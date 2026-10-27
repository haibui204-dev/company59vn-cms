<!-- 6. COMPLIANCE & ISO/HSE/ESG -->
<div class="card" style="margin-bottom: 0; border-left: 4px solid #0284c7; box-shadow: var(--shadow-sm);">
    <div style="padding: 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
        <div>
            <strong style="font-size: 1.05rem; color: var(--blue-primary);"><i class="fa-solid fa-certificate"></i> 6. Khối Chứng Chỉ ISO, HSE & ESG Bền Vững (4 Thẻ Tuân Thủ)</strong>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.2rem;">Tiêu đề khối và chi tiết 3 chứng nhận ISO/ESG (tiêu đề, nhãn, icon, danh sách gạch đầu dòng) và Thẻ Khen thưởng BQP.</p>
        </div>
        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; cursor: pointer;">
            <input type="checkbox" name="home_section_compliance_enable" value="1" {{ ($settings['home_section_compliance_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
    <div style="padding: 1.25rem;">
        <!-- Section Headers -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem; background: #f0f9ff; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #bae6fd;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Phụ đề khối (Subtitle VI)</label>
                <input type="text" name="compliance_subtitle_vi" class="form-control" value="{{ $settings['compliance_subtitle_vi'] ?? 'Tín Nhiệm & Tuân Thủ' }}" placeholder="Tín Nhiệm & Tuân Thủ">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Phụ đề khối (Subtitle EN)</label>
                <input type="text" name="compliance_subtitle_en" class="form-control" value="{{ $settings['compliance_subtitle_en'] ?? 'Trust & Compliance' }}" placeholder="Trust & Compliance">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Tiêu đề chính (Title VI)</label>
                <input type="text" name="compliance_title_vi" class="form-control" value="{{ \App\Services\HtmlSanitizerService::sectionTitleInput($settings['compliance_title_vi'] ?? 'CHỨNG CHỈ <span>ISO, HSE & ESG BỀN VỮNG</span>') }}">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Tiêu đề chính (Title EN)</label>
                <input type="text" name="compliance_title_en" class="form-control" value="{{ \App\Services\HtmlSanitizerService::sectionTitleInput($settings['compliance_title_en'] ?? 'SUSTAINABILITY <span>ISO, HSE & ESG CERTIFICATIONS</span>') }}">
            </div>
        </div>

        <!-- 4 Compliance Cards Grid -->
        <h4 style="font-size: 0.95rem; color: #0b2545; margin-bottom: 1rem; border-bottom: 1px dashed #cbd5e1; padding-bottom: 0.4rem;">
            <i class="fa-solid fa-list-check"></i> Cấu hình 4 Thẻ Chứng chỉ ISO & Tuân thủ
        </h4>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
            <!-- Card 1 -->
            <div style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span class="badge badge-info">Thẻ 1 (ISO 9001)</span>
                    <input type="text" name="iso_card_1_icon" class="form-control" style="width: 140px; font-size: 0.8rem;" value="{{ $settings['iso_card_1_icon'] ?? 'fa-solid fa-square-check' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Tiêu đề thẻ</label>
                    <input type="text" name="iso_card_1_title" class="form-control" value="{{ $settings['iso_card_1_title'] ?? 'ISO 9001:2015' }}">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Nhãn (VI)</label>
                        <input type="text" name="iso_card_1_tag_vi" class="form-control" value="{{ $settings['iso_card_1_tag_vi'] ?? 'Quản Lý Chất Lượng Tối Ưu' }}">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Nhãn (EN)</label>
                        <input type="text" name="iso_card_1_tag_en" class="form-control" value="{{ $settings['iso_card_1_tag_en'] ?? 'Optimal Quality Management' }}">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Các gạch đầu dòng (VI - mỗi dòng 1 ý)</label>
                    <textarea name="iso_card_1_items_vi" class="form-control" rows="3" style="font-size: 0.85rem;">{{ $settings['iso_card_1_items_vi'] ?? "Kiểm định 100% vật tư đầu vào trước thi công\nGiám sát kỹ thuật 3 cấp theo tiêu chuẩn BQP\nNghiệm thu chặt chẽ từng hạng mục công trình" }}</textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Các gạch đầu dòng (EN - mỗi dòng 1 ý)</label>
                    <textarea name="iso_card_1_items_en" class="form-control" rows="3" style="font-size: 0.85rem;">{{ $settings['iso_card_1_items_en'] ?? "100% incoming material inspection before construction\n3-tier technical supervision under MOD standards\nRigorous quality acceptance for every milestone" }}</textarea>
                </div>
            </div>

            <!-- Card 2 -->
            <div style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span class="badge badge-info">Thẻ 2 (ISO 45001 HSE)</span>
                    <input type="text" name="iso_card_2_icon" class="form-control" style="width: 140px; font-size: 0.8rem;" value="{{ $settings['iso_card_2_icon'] ?? 'fa-solid fa-hard-hat' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Tiêu đề thẻ</label>
                    <input type="text" name="iso_card_2_title" class="form-control" value="{{ $settings['iso_card_2_title'] ?? 'ISO 45001:2018 (HSE)' }}">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Nhãn (VI)</label>
                        <input type="text" name="iso_card_2_tag_vi" class="form-control" value="{{ $settings['iso_card_2_tag_vi'] ?? 'An Toàn & Sức Khỏe Nghề Nghiệp' }}">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Nhãn (EN)</label>
                        <input type="text" name="iso_card_2_tag_en" class="form-control" value="{{ $settings['iso_card_2_tag_en'] ?? 'Occupational Health & Safety' }}">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Các gạch đầu dòng (VI - mỗi dòng 1 ý)</label>
                    <textarea name="iso_card_2_items_vi" class="form-control" rows="3" style="font-size: 0.85rem;">{{ $settings['iso_card_2_items_vi'] ?? "100% Kỹ sư và công nhân huấn luyện HSE\nTrang bị bảo hộ đạt tiêu chuẩn quốc tế\nDuy trì chỉ số 0 tai nạn lao động nghiêm trọng" }}</textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Các gạch đầu dòng (EN - mỗi dòng 1 ý)</label>
                    <textarea name="iso_card_2_items_en" class="form-control" rows="3" style="font-size: 0.85rem;">{{ $settings['iso_card_2_items_en'] ?? "100% engineers & workers HSE safety certified\nInternational standard PPE protective gear\nZero serious workplace safety incidents" }}</textarea>
                </div>
            </div>

            <!-- Card 3 -->
            <div style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span class="badge badge-info">Thẻ 3 (Tiêu Chuẩn ESG)</span>
                    <input type="text" name="iso_card_3_icon" class="form-control" style="width: 140px; font-size: 0.8rem;" value="{{ $settings['iso_card_3_icon'] ?? 'fa-solid fa-leaf' }}" placeholder="FontAwesome Icon">
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem; font-weight: 700;">Tiêu đề thẻ</label>
                    <input type="text" name="iso_card_3_title" class="form-control" value="{{ $settings['iso_card_3_title'] ?? 'Tiêu Chuẩn ESG' }}">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Nhãn (VI)</label>
                        <input type="text" name="iso_card_3_tag_vi" class="form-control" value="{{ $settings['iso_card_3_tag_vi'] ?? 'Phát Triển Bền Vững Môi Trường' }}">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Nhãn (EN)</label>
                        <input type="text" name="iso_card_3_tag_en" class="form-control" value="{{ $settings['iso_card_3_tag_en'] ?? 'Environmental Sustainability' }}">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 0.5rem;">
                    <label class="form-label" style="font-size: 0.8rem;">Các gạch đầu dòng (VI - mỗi dòng 1 ý)</label>
                    <textarea name="iso_card_3_items_vi" class="form-control" rows="3" style="font-size: 0.85rem;">{{ $settings['iso_card_3_items_vi'] ?? "Giảm 25% phát thải khí carbon tại công trường\nTái chế 85% rác thải phế liệu xây dựng\nỨng dụng công nghệ thi công xanh tiết kiệm điện" }}</textarea>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.8rem;">Các gạch đầu dòng (EN - mỗi dòng 1 ý)</label>
                    <textarea name="iso_card_3_items_en" class="form-control" rows="3" style="font-size: 0.85rem;">{{ $settings['iso_card_3_items_en'] ?? "25% carbon emission reduction on-site\n85% construction debris recycling rate\nGreen eco-friendly power-saving technologies" }}</textarea>
                </div>
            </div>

            <!-- Card 4 -->
            <div style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span class="badge badge-warning" style="background: #fef3c7; color: #92400e;">Thẻ 4 (Khen Thưởng BQP)</span>
                    <input type="text" name="iso_card_4_icon" class="form-control" style="width: 140px; font-size: 0.8rem;" value="{{ $settings['iso_card_4_icon'] ?? 'fa-solid fa-medal' }}" placeholder="FontAwesome Icon">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Tiêu đề thẻ (VI)</label>
                        <input type="text" name="iso_card_4_title_vi" class="form-control" value="{{ $settings['iso_card_4_title_vi'] ?? 'Khen Thưởng BQP' }}">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Tiêu đề thẻ (EN)</label>
                        <input type="text" name="iso_card_4_title_en" class="form-control" value="{{ $settings['iso_card_4_title_en'] ?? 'Defense Honors & Awards' }}">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; margin-bottom: 0.5rem;">
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Nhãn (VI)</label>
                        <input type="text" name="iso_card_4_tag_vi" class="form-control" value="{{ $settings['iso_card_4_tag_vi'] ?? 'Huân Chương & Danh Hiệu' }}">
                    </div>
                    <div>
                        <label class="form-label" style="font-size: 0.8rem;">Nhãn (EN)</label>
                        <input type="text" name="iso_card_4_tag_en" class="form-control" value="{{ $settings['iso_card_4_tag_en'] ?? 'State & Military Medals' }}">
                    </div>
                </div>
                <p style="color: #64748b; font-size: 0.8rem; margin-top: 0.5rem;">
                    <i class="fa-solid fa-circle-info"></i> Danh sách Huân chương & Bằng khen hiển thị trong thẻ này được quản lý tự động từ module <strong>Quản lý Danh hiệu & Khen thưởng</strong>.
                </p>
            </div>
        </div>
    </div>
</div>
