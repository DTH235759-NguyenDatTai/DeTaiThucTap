// Hiển thị dãy tab danh mục cha và hàng danh mục con tương ứng để lọc sản phẩm
export default function CategoryTabs({ categories, selectedCategory, onCategoryChange }) {
  const rootCategories = categories.filter((cat) => cat.parent_id == null)
  const selectedObj = categories.find((cat) => String(cat.id) === String(selectedCategory))
  const activeParentId =
    selectedCategory === ''
      ? ''
      : selectedObj?.parent_id != null
        ? String(selectedObj.parent_id)
        : String(selectedCategory)

  const activeParent = rootCategories.find((cat) => String(cat.id) === activeParentId) || null
  const subCategories = activeParentId
    ? categories.filter((cat) => String(cat.parent_id) === activeParentId)
    : []

  return (
    <div className="d-flex flex-column gap-2">
      <div className="nav nav-pills flex-wrap gap-2" role="tablist" aria-label="Danh mục sản phẩm">
        <button
          type="button"
          role="tab"
          aria-selected={selectedCategory === ''}
          className={`cat-tab nav-link rounded-pill d-inline-flex align-items-center gap-2 px-3 py-2 ${
            selectedCategory === '' ? 'active' : ''
          }`}
          onClick={() => onCategoryChange('')}
        >
          Tất cả
        </button>
        {rootCategories.map((cat) => {
          const isParentActive = activeParentId === String(cat.id)
          return (
            <button
              key={cat.id}
              type="button"
              role="tab"
              aria-selected={isParentActive}
              className={`cat-tab nav-link rounded-pill d-inline-flex align-items-center gap-2 px-3 py-2 ${
                isParentActive ? 'active' : ''
              }`}
              onClick={() => onCategoryChange(String(cat.id))}
            >
              <span>{cat.name}</span>
              <span className="cat-count rounded-pill px-2 py-0">{cat.active_product_count}</span>
            </button>
          )
        })}
      </div>

      {subCategories.length > 0 && (
        <div
          className="subcategory-tabs nav nav-pills flex-wrap gap-2 p-2 rounded-3 border"
          role="tablist"
          aria-label={`Danh mục con của ${activeParent?.name || 'danh mục'}`}
        >
          <button
            type="button"
            role="tab"
            aria-selected={String(selectedCategory) === activeParentId}
            className={`subcat-tab nav-link rounded-pill d-inline-flex align-items-center gap-2 px-3 py-1 ${
              String(selectedCategory) === activeParentId ? 'active' : ''
            }`}
            onClick={() => onCategoryChange(activeParentId)}
          >
            <span>Tất cả {activeParent?.name}</span>
          </button>
          {subCategories.map((sub) => {
            const isSubActive = String(selectedCategory) === String(sub.id)
            return (
              <button
                key={sub.id}
                type="button"
                role="tab"
                aria-selected={isSubActive}
                className={`subcat-tab nav-link rounded-pill d-inline-flex align-items-center gap-2 px-3 py-1 ${
                  isSubActive ? 'active' : ''
                }`}
                onClick={() => onCategoryChange(String(sub.id))}
              >
                <span>{sub.name}</span>
                <span className="cat-count rounded-pill px-2 py-0">
                  {sub.active_product_count}
                </span>
              </button>
            )
          })}
        </div>
      )}
    </div>
  )
}
