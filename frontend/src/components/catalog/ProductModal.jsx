import { useEffect, useState } from 'react'
import { GENDER_LABELS } from '../../constants/catalog'
import { formatPriceVND } from '../../utils/format'

// Hiển thị modal chi tiết sản phẩm và cho phép chọn biến thể size/màu
export default function ProductModal({ product, onClose }) {
  const variants = product?.variants || []
  const [selectedId, setSelectedId] = useState(variants[0]?.id ?? null)

  useEffect(() => {
    if (!product) return
    // Đóng modal khi người dùng nhấn phím Escape
    const handleKeyDown = (e) => {
      if (e.key === 'Escape') onClose()
    }
    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [product, onClose])

  if (!product) return null

  const activeVariant = variants.find((v) => v.id === selectedId) || variants[0] || null

  return (
    <>
      <div className="modal-backdrop fade show" onClick={onClose} />
      <div
        className="modal fade show d-block"
        tabIndex="-1"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-product-title"
        onClick={onClose}
      >
        <div
          className="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"
          onClick={(e) => e.stopPropagation()}
        >
          <div className="modal-content modal-panel-custom border-0 shadow-lg position-relative">
            <button
              type="button"
              className="btn-close position-absolute top-0 end-0 m-3 z-3"
              onClick={onClose}
              aria-label="Đóng chi tiết sản phẩm"
            />

            <div className="modal-body p-4">
              <div className="row g-4">
                <div className="col-md-5">
                  <div className="modal-media rounded-3 overflow-hidden h-100 d-flex">
                    {product.image_url ? (
                      <img
                        src={product.image_url}
                        alt={product.name}
                        className="w-100 h-100 d-block"
                      />
                    ) : (
                      <div className="modal-placeholder w-100 p-4 d-flex flex-column align-items-center justify-content-center text-center gap-2">
                        <span className="modal-placeholder-cat fw-bold text-uppercase text-accent">
                          {product.category_name}
                        </span>
                        <span className="font-serif fs-4 fw-bold">{product.name}</span>
                        <span className="small text-body-secondary">
                          Chưa có ảnh sản phẩm (image_url = null)
                        </span>
                      </div>
                    )}
                  </div>
                </div>

                <div className="col-md-7">
                  <div className="d-flex gap-2 mb-2">
                    <span className="badge badge-category rounded-pill fw-semibold">
                      {product.category_name}
                    </span>
                    <span className="badge badge-gender rounded-pill border fw-semibold">
                      {GENDER_LABELS[product.gender] || product.gender}
                    </span>
                  </div>

                  <h2 id="modal-product-title" className="fs-4 fw-bold lh-sm mb-2">
                    {product.name}
                  </h2>

                  <div className="fs-4 fw-bold text-accent mb-2">
                    {formatPriceVND(product.price)}
                  </div>

                  <p className="text-body-secondary mb-3">
                    {product.description || 'Chưa có mô tả chi tiết cho sản phẩm này.'}
                  </p>

                  <div>
                    <div className="d-flex justify-content-between small fw-semibold mb-2">
                      <span>Biến thể (Size / Màu)</span>
                      <span>Tổng tồn kho: {product.total_stock ?? 0}</span>
                    </div>

                    {variants.length === 0 ? (
                      <p className="text-body-secondary small mb-0">
                        Sản phẩm chưa có biến thể nào.
                      </p>
                    ) : (
                      <div className="row g-2">
                        {variants.map((variant) => {
                          const isSelected = activeVariant?.id === variant.id
                          return (
                            <div key={variant.id} className="col-6">
                              <button
                                type="button"
                                className={`variant-option w-100 d-flex align-items-center justify-content-between gap-2 px-3 py-2 rounded-3 ${
                                  isSelected ? 'is-selected' : ''
                                } ${variant.stock <= 0 ? 'is-empty' : ''}`}
                                onClick={() => setSelectedId(variant.id)}
                              >
                                <span>
                                  {variant.size} · {variant.color}
                                </span>
                                <span className="small opacity-75">
                                  {variant.stock > 0 ? `Còn ${variant.stock}` : 'Hết'}
                                </span>
                              </button>
                            </div>
                          )
                        })}
                      </div>
                    )}
                  </div>

                  {activeVariant && (
                    <div className="selected-variant-box mt-3 p-3 rounded-3 d-flex flex-column gap-1">
                      <div>
                        Đã chọn: <strong>Size {activeVariant.size}</strong> — Màu{' '}
                        <strong>{activeVariant.color}</strong>
                      </div>
                      <div>
                        Variant ID: <code>#{activeVariant.id}</code> · Tồn kho:{' '}
                        <strong>{activeVariant.stock}</strong>
                      </div>
                    </div>
                  )}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </>
  )
}
