import { NAV_MENU } from '../../constants/catalog'

const HEALTH_LABELS = {
  online: 'API Connected',
  checking: 'Đang kết nối...',
  offline: 'API Offline',
}

// Kiểm tra một mục menu cấp 1 trên header có đang được chọn hay không
function isTopItemActive(item, selectedGender, selectedCategory, selectedParentId) {
  if (item.key === 'ALL') {
    return selectedGender === '' && selectedCategory === ''
  }
  if (item.filter.categoryId) {
    return (
      (selectedCategory === item.filter.categoryId ||
        selectedParentId === item.filter.categoryId) &&
      selectedGender === ''
    )
  }
  return selectedGender === item.filter.gender
}

// Hiển thị thanh điều hướng đầu trang gồm logo, menu danh mục và trạng thái API
export default function Header({
  selectedGender,
  selectedCategory,
  categories = [],
  onMenuSelect,
  healthStatus,
}) {
  const selectedCategoryObj = categories.find((cat) => String(cat.id) === String(selectedCategory))
  const selectedParentId =
    selectedCategoryObj?.parent_id != null ? String(selectedCategoryObj.parent_id) : ''

  // Áp dụng bộ lọc khi chọn mục menu và bỏ focus khỏi nút vừa bấm
  const handleSelect = (filter, e) => {
    onMenuSelect(filter)
    e?.currentTarget?.blur()
  }

  return (
    <header className="site-header sticky-top border-bottom">
      <div className="container header-inner d-flex align-items-center justify-content-between gap-3">
        <a href="#top" className="d-flex align-items-center gap-2 text-decoration-none text-dark">
          <span className="brand-mark rounded-3 bg-dark text-white d-inline-flex align-items-center justify-content-center fw-bold">
            V
          </span>
          <div>
            <span className="brand-name d-block fw-bold">VÉLA STUDIO</span>
            <span className="brand-sub d-block text-body-secondary">Clothing Store</span>
          </div>
        </a>

        <nav
          className="header-nav d-none d-md-flex align-items-center gap-1"
          aria-label="Danh mục sản phẩm chính"
        >
          {NAV_MENU.map((item) => {
            const isActive = isTopItemActive(item, selectedGender, selectedCategory, selectedParentId)
            const hasChildren = item.children.length > 0

            return (
              <div key={item.key} className={`nav-item ${hasChildren ? 'dropdown' : ''}`}>
                <button
                  type="button"
                  className={`nav-link rounded-pill border-0 d-inline-flex align-items-center gap-1 ${
                    isActive ? 'active' : ''
                  }`}
                  aria-haspopup={hasChildren ? 'true' : undefined}
                  onClick={(e) => handleSelect(item.filter, e)}
                >
                  <span>{item.label}</span>
                  {hasChildren && (
                    <span className="nav-caret" aria-hidden="true">
                      ▾
                    </span>
                  )}
                </button>

                {hasChildren && (
                  <div className="dropdown-menu p-2" role="menu" aria-label={`Danh mục ${item.label}`}>
                    <div className="dropdown-header text-uppercase fw-bold px-2 pt-1 pb-2 mb-1 border-bottom">
                      {item.label}
                    </div>
                    <div className="d-flex flex-column gap-1">
                      {item.children.map((child) => (
                        <button
                          key={`${item.key}-${child.label}`}
                          type="button"
                          role="menuitem"
                          className="dropdown-item px-2 py-2"
                          onClick={(e) =>
                            handleSelect(
                              {
                                gender: child.gender,
                                categoryId: child.categoryId,
                                q: child.q,
                              },
                              e
                            )
                          }
                        >
                          {child.label}
                        </button>
                      ))}
                    </div>
                  </div>
                )}
              </div>
            )
          })}
        </nav>

        <div>
          <div
            className={`api-pill d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill border fw-semibold bg-white api-${healthStatus}`}
            title="Trạng thái kết nối PHP API + MySQL"
          >
            <span className="api-dot" />
            <span>{HEALTH_LABELS[healthStatus] || HEALTH_LABELS.offline}</span>
          </div>
        </div>
      </div>
    </header>
  )
}
