# Verify Cheetah checkout

Use **Admin → Work & software** with a Super Admin account. Each edition keeps its own project ID and slug. Configure the server with GUMROAD_SELLER_ID and GUMROAD_ACCESS_TOKEN through the existing private environment. Use the correct seller account with read access to user, product and sales information. Never enter a token in the CMS or a support request.

1. Keep the edition on **Request only**. Set the exact HTTPS Gumroad short URL and product ID from the same listing. Save and reopen the project.
2. Choose **Verify on Gumroad**. The server checks the account, published product, unique ID and returned short URL. No sale occurs. A mismatch leaves the new mapping unverified. If an existing listing changes at Gumroad, switch to Request only before retesting.
3. Check the webhook and refund flow separately under P0.2. Provider test events cannot grant a license. Validate the amount, currency and edition against the listing. Confirm access revocation, including already prepared download tickets.
4. After acceptance choose **Gumroad when configured** for that edition only. Verify the public button after revalidation. Repeat for Lite. To turn off direct checkout choose Request only and retain the product mapping for prior buyers.
