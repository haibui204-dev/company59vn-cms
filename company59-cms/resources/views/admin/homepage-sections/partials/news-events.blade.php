<!-- 8. NEWS & PR -->
<div class="card" style="margin-bottom: 0; border-left: 4px solid #ec4899;">
    <div style="padding: 1.25rem; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <strong style="font-size: 1rem; color: var(--blue-primary);"><i class="fa-solid fa-newspaper"></i> 8. Khối Tin tức Sự kiện & Hoạt động Quân sự</strong>
            <p style="color: #64748b; font-size: 0.85rem; margin-top: 0.2rem;">3 bài viết tin tức mới nhất có đính kèm tin nóng.</p>
        </div>
        <label style="display: flex; align-items: center; gap: 0.5rem; font-weight: 700; cursor: pointer;">
            <input type="checkbox" name="home_section_news_enable" value="1" {{ ($settings['home_section_news_enable'] ?? '1') === '1' ? 'checked' : '' }}>
            Hiển thị khối
        </label>
    </div>
</div>
