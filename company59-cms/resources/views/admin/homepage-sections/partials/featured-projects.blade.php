<!-- 4. FEATURED PROJECTS -->
<div class="card" style="margin-bottom: 0; border-left: 4px solid #3b82f6;">
    <div style="padding: 1.25rem; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <strong style="font-size: 1rem; color: var(--blue-primary);"><i class="fa-solid fa-building-circle-check"></i> 4. Khối Công trình & Dự án Trọng điểm</strong>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.2rem;">Tự động hiển thị các công trình được tích chọn "Nổi bật" trong module Công trình.</p>
        </div>
        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; cursor: pointer;">
            <input type="checkbox" name="home_section_projects_enable" value="1" {{ ($settings['home_section_projects_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
</div>
