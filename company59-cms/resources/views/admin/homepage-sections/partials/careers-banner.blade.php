<!-- 9. CAREERS RECRUITMENT BANNER -->
<div class="card" style="margin-bottom: 0; border-left: 4px solid #f59e0b; box-shadow: var(--shadow-sm);">
    <div style="padding: 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; background: #f8fafc;">
        <div>
            <strong style="font-size: 1.05rem; color: var(--blue-primary);"><i class="fa-solid fa-user-plus"></i> 9. Khối Banner Tuyển Dụng & Gia Nhập Đội Ngũ</strong>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.2rem;">Khẩu hiệu tuyển dụng nhân tài, các vị trí then chốt và hộp tải Form mẫu đơn đăng ký.</p>
        </div>
        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; cursor: pointer;">
            <input type="checkbox" name="home_section_careers_enable" value="1" {{ ($settings['home_section_careers_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
    <div style="padding: 1.25rem;">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Tiêu đề Banner (VI)</label>
                <input type="text" name="careers_banner_title_vi" class="form-control" value="{{ $settings['careers_banner_title_vi'] ?? 'GIA NHẬP ĐỘI NGŨ CÔNG TY 59' }}">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-weight: 700;">Tiêu đề Banner (EN)</label>
                <input type="text" name="careers_banner_title_en" class="form-control" value="{{ $settings['careers_banner_title_en'] ?? 'JOIN COMPANY 59 TEAM' }}">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Mô tả lời mời (VI)</label>
                <textarea name="careers_banner_desc_vi" class="form-control" rows="2">{{ $settings['careers_banner_desc_vi'] ?? 'Chúng tôi luôn chào đón các kỹ sư, chuyên gia và công nhân lành nghề có tâm huyết, sẵn sàng cùng Công ty 59 kiến tạo nên những công trình vươn tầm.' }}</textarea>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Mô tả lời mời (EN)</label>
                <textarea name="careers_banner_desc_en" class="form-control" rows="2">{{ $settings['careers_banner_desc_en'] ?? 'We warmly welcome engineers, specialists and skilled personnel dedicated to building landmark defense and civil projects together with Company 59.' }}</textarea>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Các vị trí then chốt (VI - mỗi dòng 1 ý)</label>
                <textarea name="careers_banner_items_vi" class="form-control" rows="3">{{ $settings['careers_banner_items_vi'] ?? "Kỹ sư Xây dựng Dân dụng & Công nghiệp\nKỹ sư Cầu đường, Hạ tầng kỹ thuật\nChuyên viên Kế hoạch - Vật tư - An toàn HSE" }}</textarea>
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label">Các vị trí then chốt (EN - mỗi dòng 1 ý)</label>
                <textarea name="careers_banner_items_en" class="form-control" rows="3">{{ $settings['careers_banner_items_en'] ?? "Civil & Industrial Construction Engineers\nRoad, Bridge & Infrastructure Engineers\nPlanning, Material & HSE Safety Specialists" }}</textarea>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; background: #fffbeb; padding: 1rem; border-radius: var(--radius-sm); border: 1px solid #fde68a;">
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 700;">Tiêu đề Hộp Form (VI)</label>
                <input type="text" name="careers_download_title_vi" class="form-control" value="{{ $settings['careers_download_title_vi'] ?? 'Form Ứng Tuyển' }}">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 0.85rem; font-weight: 700;">Tiêu đề Hộp Form (EN)</label>
                <input type="text" name="careers_download_title_en" class="form-control" value="{{ $settings['careers_download_title_en'] ?? 'Application Form' }}">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 0.85rem;">Mô tả Hộp Form (VI)</label>
                <input type="text" name="careers_download_desc_vi" class="form-control" value="{{ $settings['careers_download_desc_vi'] ?? 'Tải mẫu đơn đăng ký tuyển dụng của Công ty 59' }}">
            </div>
            <div class="form-group" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 0.85rem;">Mô tả Hộp Form (EN)</label>
                <input type="text" name="careers_download_desc_en" class="form-control" value="{{ $settings['careers_download_desc_en'] ?? 'Download Company 59 employment application template' }}">
            </div>
        </div>
    </div>
</div>
