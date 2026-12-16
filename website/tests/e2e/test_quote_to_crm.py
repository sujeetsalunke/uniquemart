from playwright.sync_api import sync_playwright


def run_quote_to_crm_e2e():
    with sync_playwright() as p:
        browser = p.chromium.launch(channel="chrome", headless=True)
        ctx = browser.new_context(viewport={"width": 1440, "height": 900})
        page = ctx.new_page()

        # 1. Add product to Quote Basket with UTM params
        page.goto("http://127.0.0.1:3000/products/premium-eco-jute-bag?utm_source=google&utm_campaign=e2e_test", wait_until="load", timeout=30000)
        page.wait_for_timeout(400)
        page.get_by_role("button", name="Add to Quote Basket").click()
        page.wait_for_timeout(300)

        # 2. Go to /quote-basket
        page.goto("http://127.0.0.1:3000/quote-basket", wait_until="load", timeout=30000)
        page.wait_for_timeout(400)
        assert "Premium Eco Jute Bag" in page.content()

        # 3. Verify SVG upload is rejected
        page.set_input_files("input[type='file']", {
            "name": "bad.svg",
            "mimeType": "image/svg+xml",
            "buffer": b"<svg></svg>",
        })
        page.wait_for_timeout(200)
        assert "SVG" in page.locator("[role='alert']").first.inner_text()

        # 4. Upload valid 1x1 PNG & fill corporate details
        png_1x1 = (
            b"\x89PNG\r\n\x1a\n\x00\x00\x00\rIHDR\x00\x00\x00\x01\x00\x00\x00\x01"
            b"\x08\x06\x00\x00\x00\x1f\x15c4\x00\x00\x00\nIDATx\x9cc\x00\x01\x00\x00"
            b"\x05\x00\x01\r\n-\xb4\x00\x00\x00\x00IEND\xaeB`\x82"
        )
        page.set_input_files("input[type='file']", {
            "name": "logo.png",
            "mimeType": "image/png",
            "buffer": png_1x1,
        })
        page.fill("#qb-company", "E2E Verification Corp")
        page.fill("#qb-contact", "E2E Tester")
        page.fill("#qb-email", "e2e@example.com")
        page.fill("#qb-phone", "9876500001")
        page.fill("#qb-gst", "27AABCU9603R1ZM")
        page.fill("#qb-city", "Pune")

        page.get_by_role("button", name="Submit Bulk Quote Request").click()
        page.wait_for_url("**/quote-thank-you**", timeout=15000)
        page.wait_for_timeout(400)

        thank_you_text = page.locator("body").inner_text()
        assert "Thank You!" in thank_you_text
        print("E2E PASSED: quote_to_crm ->", page.url)

        ctx.close()
        browser.close()


if __name__ == "__main__":
    run_quote_to_crm_e2e()
