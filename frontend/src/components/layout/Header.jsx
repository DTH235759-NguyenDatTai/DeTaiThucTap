import { NAV_MENU } from '../../constants/catalog'

const HEALTH_LABELS = {
  online: 'API Connected',
  checking: 'Đang kết nối...',
  offline: 'API Offline',
}

// Kiểm tra một mục menu cấp 1 trên header có đang được chọn hay không
function isTopItemActive(item, selectedGender, selectedCategory) {
  if (item.key === 'ALL') {
    return selectedGender === '' && selectedCategory === ''
  }
  if (item.filter.categoryId) {
    return selectedCategory === item.filter.categoryId && selectedGender === ''
  }
  return selectedGender === item.filter.gender
}

// Hiển thị thanh điều hướng đầu trang gồm logo, menu danh mục và trạng thái API
export default function Header({ selectedGender, selectedCategory, onMenuSelect, healthStatus }) {
  // Áp dụng bộ lọc khi chọn mục menu và bỏ focus khỏi nút vừa bấm
  const handleSelect = (filter, e) => {
    onMenuSelect(filter)
    e?.currentTarget?.blur()
  }

  return (
    <header className="site-header">
      <div className="container header-inner">
        <a href="#top" className="brand">
          <span className="brand-mark">V</span>
          <div>
            <span className="brand-name">VÉLA STUDIO</span>
            <span className="brand-sub">Clothing Store</span>
          </div>
        </a>

        <nav className="header-nav" aria-label="Danh mục sản phẩm chính">
          {NAV_MENU.map((item) => {
            const isActive = isTopItemActive(item, selectedGender, selectedCategory)
            const hasChildren = item.children.length > 0

            return (
              <div key={item.key} className="nav-item">
                <button
                  type="button"
                  className={`nav-link ${isActive ? 'is-active' : ''}`}
                  aria-haspopup={hasChildren ? 'true' : undefined}
                  onClick={(e) => handleSelect(item.filter, e)}
                >
                  <span>{item.label}</span>
                  {hasChildren && <span className="nav-caret" aria-hidden="true">▾</span>}
                </button>

                {hasChildren && (
                  <div className="nav-dropdown" role="menu" aria-label={`Danh mục ${item.label}`}>
                    <div className="nav-dropdown-title">{item.label}</div>
                    <div className="nav-dropdown-list">
                      {item.children.map((child) => (
                        <button
                          key={`${item.key}-${child.label}`}
                          type="button"
                          role="menuitem"
                          className="nav-dropdown-link"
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

        <div className="header-right">
          <div className={`api-pill api-${healthStatus}`} title="Trạng thái kết nối PHP API + MySQL">
            <span className="api-dot" />
            <span>{HEALTH_LABELS[healthStatus] || HEALTH_LABELS.offline}</span>
          </div>
        </div>
      </div>
    </header>
  )
}
