<!-- 3. CORE CAPABILITIES -->
<div class="card" style="margin-bottom: 0; border-left: 4px solid #10b981;">
    <div style="padding: 1.25rem; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <strong style="font-size: 1rem; color: var(--blue-primary);"><i class="fa-solid fa-shield-halved"></i> 3. Khối Năng lực Cốt lõi & Lĩnh vực Hoạt động</strong>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.2rem;">Xây dựng dân dụng, công trình quốc phòng, hạ tầng giao thông & biển đảo.</p>
        </div>
        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; cursor: pointer;">
            <input type="checkbox" name="home_section_capabilities_enable" value="1" {{ ($settings['home_section_capabilities_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
</div>
