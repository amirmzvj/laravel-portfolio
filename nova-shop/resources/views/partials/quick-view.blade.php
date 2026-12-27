<div class="modal-backdrop" id="quickViewModal" hidden>
    <div class="modal-card quick-view-card" role="dialog" aria-modal="true" aria-labelledby="quickViewName">
        <button type="button" class="modal-close" data-close-modal aria-label="بستن">×</button>
        <div class="quick-view-grid">
            <div class="quick-view-media">
                <img id="quickViewImage" src="" alt="">
                <span class="discount-badge" id="quickViewDiscount" hidden></span>
            </div>
            <div class="quick-view-info">
                <span class="product-category" id="quickViewCategory"></span>
                <h3 id="quickViewName">مشاهده‌ی سریع</h3>
                <div class="product-meta">
                    <span class="rating">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l2.9 6.3 6.9.8-5.1 4.7 1.4 6.8L12 17.3 5.9 20.6l1.4-6.8L2.2 9.1l6.9-.8z"/></svg>
                        <span id="quickViewRating"></span>
                    </span>
                    <span id="quickViewSales"></span>
                </div>
                <p class="quick-view-desc" id="quickViewDesc"></p>
                <div class="product-price">
                    <del id="quickViewOldPrice" hidden></del>
                    <strong id="quickViewPrice"></strong>
                </div>
                <p class="stock-ok" id="quickViewStock"></p>
                <form class="add-to-cart-form" id="quickViewForm" action="" method="post">
                    @csrf
                    <div class="qty-stepper" data-stepper>
                        <button type="button" data-step="-1" aria-label="کم کردن تعداد">−</button>
                        <input type="number" name="quantity" id="quickViewQty" value="1" min="1" aria-label="تعداد">
                        <button type="button" data-step="1" aria-label="زیاد کردن تعداد">+</button>
                    </div>
                    <button class="btn btn-primary" type="submit" id="quickViewAddBtn">افزودن به سبد خرید</button>
                </form>
                <a class="text-link" id="quickViewLink" href="#">مشاهده‌ی جزئیات کامل کالا ←</a>
            </div>
        </div>
    </div>
</div>
