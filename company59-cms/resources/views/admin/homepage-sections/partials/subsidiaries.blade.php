<!-- 7. SUBSIDIARIES -->
<div class="card" style="margin-bottom: 0; border-left: 4px solid #14b8a6;">
    <div style="padding: 1.25rem; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <strong style="font-size: 1rem; color: var(--blue-primary);"><i class="fa-solid fa-network-wired"></i> 7. Khối Mạng lưới Đơn vị & Công ty Thành viên</strong>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.2rem;">Danh bạ và liên kết trực tiếp tới các công ty con, xí nghiệp trực thuộc.</p>
        </div>
        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; cursor: pointer;">
            <input type="checkbox" name="home_section_subsidiaries_enable" value="1" {{ ($settings['home_section_subsidiaries_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
</div>
