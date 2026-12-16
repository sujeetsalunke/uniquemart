from playwright.sync_api import sync_playwright


def run_catalog_dynamic_e2e():
    with sync_playwright() as p:
        browser = p.chromium.launch(channel="chrome", headless=True)
        ctx = browser.new_context(viewport={"width": 1440, "height": 900})
        page = ctx.new_page()

        # 1. Catalog loads with dynamic products & category pills
        resp = page.goto("http://127.0.0.1:3000/products", wait_until="load", timeout=30000)
        assert resp and resp.status == 200
        assert page.locator("article").count() >= 1

        # 2. Navigate to Eco Jute Bag PDP and verify Bulk Calculator math
        page.goto("http://127.0.0.1:3000/products/premium-eco-jute-bag", wait_until="load", timeout=30000)
        page.wait_for_timeout(500)
        h1_text = page.locator("h1").inner_text()
        assert "Eco Jute Bag" in h1_text

        qty_input = page.locator("#bulk-qty-input")
        assert qty_input.input_value() == "100"
        body_text = page.locator("body").inner_text()
        assert "11,400" in body_text, f"Expected 11,400 in PDP text"

        # 3. Increase quantity to 500 and verify updated tier math
        qty_input.fill("500")
        page.wait_for_timeout(300)
        assert "12% OFF" in page.locator("body").inner_text()

        # 4. Add to Quote Basket and verify Header badge increments
        page.get_by_role("button", name="Add to Quote Basket").click()
        page.wait_for_timeout(400)
        quote_btn_text = page.locator("header button", has_text="Get Quote").inner_text()
        assert "1" in quote_btn_text, f"Expected basket count 1, got: {quote_btn_text}"

        ctx.close()
        browser.close()
        print("E2E PASSED: catalog_dynamic")


if __name__ == "__main__":
    run_catalog_dynamic_e2e()
