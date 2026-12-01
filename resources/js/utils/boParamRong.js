// Bỏ tham số rỗng khỏi URL; giữ lại 0 vì là giá trị hợp lệ (tầng trệt)
export default function boParamRong(params) {
    return Object.fromEntries(Object.entries(params).filter(([, v]) => v !== '' && v != null));
}
