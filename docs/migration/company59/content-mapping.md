# Source to Target Content & Domain Entity Mapping Matrix

- **Generated At**: 2026-08-14 16:49:34
- **Staging Directory**: `storage/migration/company59/normalized/`

## 1. Domain Entity Summary

| Domain Entity | Target CMS Table / Model | Staging File | Normalized Count |
|---|---|---|---|
| **Categories** | `Category / CategoryDescription` | `categories.json` | **6** |
| **Projects** | `Congtrinhxaydung / Duandautu` | `projects.json` | **11** |
| **News** | `News / NewsDescription` | `news.json` | **18** |
| **Leadership** | `Leadership / LeadershipDescription` | `leadership.json` | **6** |
| **History** | `HistoryTimeline` | `history.json` | **3** |
| **Subsidiaries** | `Congtythanhvien` | `subsidiaries.json` | **5** |
| **Awards** | `Award / AwardTranslation` | `awards.json` | **3** |
| **Jobs** | `Recruitment / RecruitmentDescription` | `jobs.json` | **5** |
| **Videos** | `Video / VideoDescription` | `videos.json` | **4** |
| **Company** | `Gioithieu / GioithieuDescription` | `company.json` | **34** |

## 2. Legacy OpenCart URL to Canonical Target Route Mapping (301 Redirects)

| Legacy Source Path | Canonical Target Route | Status Code | Entity Type |
|---|---|---|---|
| `/gioi-thieu.html` | `/gioi-thieu` | **301** | `company` |
| `/gioi-thieu/lich-su-hinh-thanh-va-phat-trien.html` | `/lich-su-truyen-thong` | **301** | `history` |
| `/gioi-thieu/gia-tri-cot-loi.html` | `/gioi-thieu` | **301** | `company` |
| `/gioi-thieu/linh-vuc-hoat-dong.html` | `/gioi-thieu` | **301** | `company` |
| `/gioi-thieu/chinh-sach-chat-luong.html` | `/gioi-thieu` | **301** | `company` |
| `/gioi-thieu/so-do-to-chuc.html` | `/gioi-thieu` | **301** | `company` |
| `/gioi-thieu/ban-lanh-dao.html` | `/ban-lanh-dao` | **301** | `leadership` |
| `/gioi-thieu/giai-thuong.html` | `/gioi-thieu#awards` | **301** | `award` |
| `/gioi-thieu/phim-tu-lieu.html` | `/#visual-showcase` | **301** | `video` |
| `/cong-ty-thanh-vien.html` | `/cong-ty-thanh-vien` | **301** | `subsidiary_index` |
| `/cong-trinh-xay-dung.html` | `/cong-trinh` | **301** | `project_category` |
| `/cong-trinh-xay-dung/cong-trinh-dan-dung.html` | `/cong-trinh` | **301** | `project_category` |
| `/cong-trinh-xay-dung/cong-trinh-dang-thi-cong.html` | `/cong-trinh` | **301** | `project_category` |
| `/cong-trinh-xay-dung/cong-trinh-ha-tang-co-so.html` | `/cong-trinh` | **301** | `project_category` |
| `/du-an-dau-tu.html` | `/du-an-dau-tu` | **301** | `investment_category` |
| `/tin-tuc.html` | `/tin-tuc` | **301** | `news_category` |
| `/tin-tuc/tin-cong-ty.html` | `/tin-tuc` | **301** | `news_category` |
| `/tin-tuc/tin-tuc-cong-trinh.html` | `/tin-tuc` | **301** | `news_category` |
| `/tuyen-dung.html` | `/tuyen-dung` | **301** | `recruitment_index` |
| `/tuyen-dung/moi-truong-lam-viec.html` | `/tuyen-dung` | **301** | `recruitment_index` |
| `/tuyen-dung/vi-tri-tuyen-dung.html` | `/tuyen-dung` | **301** | `recruitment_index` |
| `/tuyen-dung/qui-che-tuyen-dung.html` | `/tuyen-dung` | **301** | `recruitment_index` |
| `/lien-he.html` | `/lien-he` | **301** | `contact` |
| `/index.php?route=information/information&information_id=1` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=2` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=3` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=4` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=5` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=6` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=7` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=8` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=9` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=10` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=11` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=12` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=13` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=14` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=15` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=16` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=17` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=18` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=19` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=20` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=21` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=22` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=23` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=24` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=25` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=26` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=27` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=28` | `/gioi-thieu` | **301** | `company` |
| `/index.php?route=information/information&information_id=29` | `/gioi-thieu` | **301** | `company` |
| `/view-video.html?gioithieu_id=32` | `/#visual-showcase` | **301** | `video` |
| `/view-video.html?gioithieu_id=33` | `/#visual-showcase` | **301** | `video` |
| `/view-video.html?gioithieu_id=46` | `/#visual-showcase` | **301** | `video` |
| `/tin-tuc/tin-cong-ty/lorem-ipsum-is-simply-dummy-text-of-the-printing-and-typesetting-industry-lorem-ipsum-has-been-the-industrys-standard-dummy-text-ever-since-the-1500s-3cong-ty-59-to-chuc-kiem-tra-dieu-lenh-doi-ngu-va-dieu-lenh-quan-ly-bo-doi-nam-2026.html` | `/tin-tuc/cong-ty-59-to-chuc-kiem-tra-dieu-lenh-doi-ngu-va-dieu-lenh-quan-ly-bo-doi-nam-2026` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/lorem-ipsum-is-simply-dummy-text-of-the-printing-and-typesetting-industry-lorem-ipsum-has-been-the-industrys-standard-dummy-text-ever-since-the-1500s-16.html` | `/tin-tuc/hoi-khoa-hoc-ky-thuat-xay-dung-tp-ho-chi-minh-tham-va-lam-viec-tai-cong-ty-tnhh-mtv-59` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/giai-pickleball-mo-rong-chao-mung-49-nam-ngay-truyen-thong-cong-ty-0771977-%E2%80%93-0772026.html` | `/lich-su-truyen-thong` | **301** | `history` |
| `/tin-tuc/tin-cong-ty/cong-ty-59-to-chuc-chuong-trinh-giao-luu-teambuilding-nam-2026-trong-chuoi-hoat-dong-chao-mung--ky-niem-49-nam-ngay-truyen-thong-cong-ty.html` | `/lich-su-truyen-thong` | **301** | `history` |
| `/tin-tuc/tin-cong-ty/cong-ty-59-to-chuc-thanh-cong-dai-hoi-thi-dua-quyet-thang-giai-doan-2019---2024.html` | `/tin-tuc/cong-ty-59-to-chuc-thanh-cong-dai-hoi-thi-dua-quyet-thang-giai-doan-2019-2024` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/to-chuc-hoi-nghi-tong-ket-nam-2024.html` | `/tin-tuc/to-chuc-hoi-nghi-tong-ket-nam-2024` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/hoi-phu-nu-co-so-cong-ty-59-to-chuc-gap-mat-hoi-vien-phu-nu-trong-don-vi-nhan-ky-niem-115-nam-ngay-quoc-te-phu-nu-083.html` | `/tin-tuc/hoi-phu-nu-co-so-cong-ty-59-to-chuc-gap-mat-hoi-vien-phu-nu-trong-don-vi-nhan-ky-niem-115-nam-ngay-quoc-te-phu-nu-083` | **301** | `news` |
| `/cong-trinh-xay-dung/cong-trinh-dan-dung/nha-b2---tong-cuc-chinh-tri.html` | `/cong-trinh/nha-b2-tong-cuc-chinh-tri` | **301** | `project_construction` |
| `/cong-trinh-xay-dung/cong-trinh-dan-dung/so-chi-huy-co-quan-bqp---ba-dinh---ha-noi.html` | `/cong-trinh/so-chi-huy-co-quan-bqp-ba-dinh-ha-noi` | **301** | `project_construction` |
| `/cong-trinh-xay-dung/cong-trinh-ha-tang-co-so/co-so-ha-tang-kcn-viet-nam---singapo.html` | `/cong-trinh/co-so-ha-tang-kcn-viet-nam-singapo` | **301** | `project_construction` |
| `/cong-ty-thanh-vien/xi-nghiep-159.html` | `/cong-ty-thanh-vien/xi-nghiep-159` | **301** | `subsidiary` |
| `/cong-ty-thanh-vien/xi-nghiep-259.html` | `/cong-ty-thanh-vien/xi-nghiep-259` | **301** | `subsidiary` |
| `/cong-ty-thanh-vien/xi-nghiep-359.html` | `/cong-ty-thanh-vien/xi-nghiep-359` | **301** | `subsidiary` |
| `/cong-ty-thanh-vien/kd-bds.html` | `/cong-ty-thanh-vien/xi-nghiep-459` | **301** | `subsidiary` |
| `/cong-ty-thanh-vien/xi-nghiep-559.html` | `/cong-ty-thanh-vien/xi-nghiep-559` | **301** | `subsidiary` |
| `/cong-trinh-xay-dung/cong-trinh-dan-dung/nha-o-cbcnv-lien-hiep-van-tai-duong-sat.html` | `/cong-trinh/nha-o-cbcnv-lien-hiep-van-tai-duong-sat` | **301** | `project_construction` |
| `/cong-trinh-xay-dung/cong-trinh-dan-dung/trung-tam-tdtt-quoc-phong-iiqk7.html` | `/cong-trinh/trung-tam-tdtt-quoc-phong-iiqk7` | **301** | `project_construction` |
| `/cong-trinh-xay-dung/cong-trinh-dan-dung/khach-san-4-sao-bestwestern-sapaly-hotel.html` | `/cong-trinh/khach-san-4-sao-bestwestern-sapaly-hotel` | **301** | `project_construction` |
| `/cong-trinh-xay-dung/cong-trinh-dang-thi-cong/nha-xuong-cong-ty-tnhh-komega-x.html` | `/cong-trinh/nha-xuong-cong-ty-tnhh-komega-x` | **301** | `project_construction` |
| `/cong-trinh-xay-dung/cong-trinh-dang-thi-cong/cong-ty-co-phan-nhua-youl-chon-vina.html` | `/cong-trinh/cong-ty-co-phan-nhua-youl-chon-vina` | **301** | `project_construction` |
| `/du-an-dau-tu/cao-oc-van-phong-cong-ty-59.html` | `/du-an-dau-tu/cao-oc-van-phong-cong-ty-59` | **301** | `project_investment` |
| `/du-an-dau-tu/tt-thuong-mai---van-hoa---the-thao-quoc-phong.html` | `/du-an-dau-tu/tt-thuong-mai-van-hoa-the-thao-quoc-phong` | **301** | `project_investment` |
| `/du-an-dau-tu/khu-hau-can--ky-thuat-cua-cong-ty.html` | `/du-an-dau-tu/khu-hau-can-ky-thuat-cua-cong-ty` | **301** | `project_investment` |
| `/tin-tuc/tin-cong-ty/phat-dong-thi-dua-va-tang-qua-doan-vien-tai-cong-trinh-xa.html` | `/tin-tuc/phat-dong-thi-dua-va-tang-qua-doan-vien-tai-cong-trinh-xa` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/giai-thi-dau-bong-ban-chao-mung-ky-niem-79-nam-ngay-thanh-lap-qdnd-viet-nam-22121944---22122023.html` | `/tin-tuc/giai-thi-dau-bong-ban-chao-mung-ky-niem-79-nam-ngay-thanh-lap-qdnd-viet-nam-22121944-22122023` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/cong-ty-tnhh-mtv-59bttm-to-chuc-hoi-nghi-tong-ket-nam-2023-phuong-huong-nhiem-vu-nam-2024.html` | `/tin-tuc/cong-ty-tnhh-mtv-59bttm-to-chuc-hoi-nghi-tong-ket-nam-2023-phuong-huong-nhiem-vu-nam-2024` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/trao-nha-tinh-nghia-tai-nghe-an.html` | `/tin-tuc/trao-nha-tinh-nghia-tai-nghe-an` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/cong-ty-59-to-chuc-huan-luyen-quan-su-nam-2023.html` | `/tin-tuc/cong-ty-59-to-chuc-huan-luyen-quan-su-nam-2023` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/to-chuc-thanh-cong-dai-hoi-cong-doan-co-so-cong-ty-tnhh-mtv-59-nhiem-ky-2023---2028.html` | `/tin-tuc/to-chuc-thanh-cong-dai-hoi-cong-doan-co-so-cong-ty-tnhh-mtv-59-nhiem-ky-2023-2028` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/cong-ty-59-gap-mat-dau-xuan-quy-mao.html` | `/tin-tuc/cong-ty-59-gap-mat-dau-xuan-quy-mao` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/cong-ty-59-goi-banh-chung-ngay-giap-tet.html` | `/tin-tuc/chuong-trinh-goi-banh-chung-mung-dang-quang-vinh-mung-xuan-quy-mao-2023` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/hoi-nghi-nguoi-lao-dong-nam-2023.html` | `/tin-tuc/hoi-nghi-nguoi-lao-dong-nam-2023` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/nhung-hoat-dong-huong-ve-dai-hoi-doan-cac-cap.html` | `/tin-tuc/nhung-hoat-dong-huong-ve-dai-hoi-doan-cac-cap` | **301** | `news` |
| `/tin-tuc/tin-cong-ty/hoi-nghi-doan-co-so-cong-ty-59-nhiem-ky-2022---2027.html` | `/tin-tuc/hoi-nghi-doan-co-so-cong-ty-59-nhiem-ky-2022-2027` | **301** | `news` |
| `/tin-tuc/tin-tuc-cong-trinh/le-phat-dong-thi-dua-bien-dao-que-huong.html` | `/tin-tuc/le-phat-dong-thi-dua-bien-dao-que-huong` | **301** | `news` |
| `/tin-tuc/tin-tuc-cong-trinh/phat-dong-thi-dua-va-tang-qua-doan-vien-tai-cong-trinh-xa-1.html` | `/tin-tuc/phat-dong-thi-dua-va-tang-qua-doan-vien-tai-cong-trinh-xa-2` | **301** | `news` |
| `/tuyen-dung/lorem-ipsum-is-simply-dummy-text-7.html` | `/tuyen-dung` | **301** | `recruitment` |
| `/tuyen-dung/lorem-ipsum-is-simply-dummy-text-18.html` | `/tuyen-dung` | **301** | `recruitment` |
| `/tuyen-dung/lorem-ipsum-is-simply-dummy-text-16.html` | `/tuyen-dung` | **301** | `recruitment` |
| `/tuyen-dung/lorem-ipsum-is-simply-dummy-text-14.html` | `/tuyen-dung` | **301** | `recruitment` |
| `/tuyen-dung/lorem-ipsum-is-simply-dummy-text-12.html` | `/tuyen-dung` | **301** | `recruitment` |
