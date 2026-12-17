---
description: Phân tích lỗi chi tiết trước, chỉ sửa code khi người dùng yêu cầu
---

# Quy trình xử lý khi người dùng báo lỗi

Khi người dùng gửi thông báo lỗi, stack trace, hoặc mô tả sự cố:

1. **Không tự ý chỉnh sửa file hoặc chạy lệnh sửa lỗi ngay**, trừ khi người dùng đã yêu cầu rõ ràng trong cùng lượt (ví dụ: "hãy sửa lỗi giùm tôi", "sửa luôn giúp tôi").
2. Ở lượt phản hồi đầu tiên, luôn trình bày rõ ràng theo 3 phần:
   - **Dấu hiệu nhận biết lỗi**: Giải thích điểm mấu chốt trong log/thông báo lỗi cho thấy nguyên nhân.
   - **Lỗi ở đâu**: Chỉ rõ file, dòng, cấu hình hoặc thành phần liên quan.
   - **Cách sửa**: Hướng dẫn cụ thể các bước/thay đổi cần làm.
3. Chờ người dùng xác nhận hoặc yêu cầu sửa rồi mới thực hiện chỉnh sửa mã nguồn.
