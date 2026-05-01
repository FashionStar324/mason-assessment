import { test, expect } from '@playwright/test'

test.beforeEach(async ({ page }) => {
    await page.goto('/')
})

// ---------------------------------------------------------------------------
// Default state — "All" selected
// ---------------------------------------------------------------------------

test('page loads with All selected in company dropdown', async ({ page }) => {
    const companySelect = page.locator('#global-company')
    await expect(companySelect).toHaveValue('')
})

test('Company column is visible in entry row when All is selected', async ({ page }) => {
    await expect(page.getByRole('columnheader', { name: 'Company' })).toBeVisible()
})

test('Employee and Task fields are disabled until company is chosen in row', async ({ page }) => {
    const row = page.locator('tbody tr').first()
    // find Employee select (second select in row, since Company is first)
    const selects = row.locator('select')
    await expect(selects.nth(1)).toBeDisabled()  // Employee
    await expect(selects.nth(3)).toBeDisabled()  // Task
})

test('Project field is disabled until employee is chosen', async ({ page }) => {
    const row     = page.locator('tbody tr').first()
    const selects = row.locator('select')
    await expect(selects.nth(2)).toBeDisabled()  // Project
})

// ---------------------------------------------------------------------------
// Locking to a specific company
// ---------------------------------------------------------------------------

test('locking to a company hides the Company column', async ({ page }) => {
    await page.locator('#global-company').selectOption({ index: 1 })
    await expect(page.getByRole('columnheader', { name: 'Company' })).not.toBeVisible()
})

test('locking to a company shows the locked hint', async ({ page }) => {
    await page.locator('#global-company').selectOption({ index: 1 })
    await expect(page.getByText('All rows locked to the selected company')).toBeVisible()
})

test('switching back to All restores the Company column', async ({ page }) => {
    await page.locator('#global-company').selectOption({ index: 1 })
    await page.locator('#global-company').selectOption({ value: '' })
    await expect(page.getByRole('columnheader', { name: 'Company' })).toBeVisible()
})

test('switching back to All hides the locked hint', async ({ page }) => {
    await page.locator('#global-company').selectOption({ index: 1 })
    await page.locator('#global-company').selectOption({ value: '' })
    await expect(page.getByText('All rows locked to the selected company')).not.toBeVisible()
})

// ---------------------------------------------------------------------------
// Filling in a row and submitting
// ---------------------------------------------------------------------------

test('selecting company in row enables Employee and Task', async ({ page }) => {
    const row     = page.locator('tbody tr').first()
    const selects = row.locator('select')

    // Pick the first real company option
    await selects.nth(0).selectOption({ index: 1 })

    await expect(selects.nth(1)).toBeEnabled()
    await expect(selects.nth(3)).toBeEnabled()
})

test('selecting employee enables Project', async ({ page }) => {
    const row     = page.locator('tbody tr').first()
    const selects = row.locator('select')

    await selects.nth(0).selectOption({ index: 1 })  // company
    await selects.nth(1).selectOption({ index: 1 })  // employee

    await expect(selects.nth(2)).toBeEnabled()
})

test('submitting a valid entry shows success banner', async ({ page }) => {
    await page.locator('#global-company').selectOption({ index: 1 })

    const row     = page.locator('tbody tr').first()
    const selects = row.locator('select')

    await selects.nth(0).selectOption({ index: 1 })  // employee
    await selects.nth(1).selectOption({ index: 1 })  // project
    await selects.nth(2).selectOption({ index: 1 })  // task
    await row.locator('input[type="number"]').fill('4')

    await page.getByRole('button', { name: /submit/i }).click()

    await expect(page.getByText(/submitted successfully/i)).toBeVisible()
})

// ---------------------------------------------------------------------------
// Validation
// ---------------------------------------------------------------------------

test('submitting an empty row shows validation errors', async ({ page }) => {
    await page.getByRole('button', { name: /submit/i }).click()
    await expect(page.getByText('Some rows have errors')).toBeVisible()
})

test('error banner disappears after fixing errors and resubmitting', async ({ page }) => {
    await page.locator('#global-company').selectOption({ index: 1 })

    // Submit empty to trigger errors
    await page.getByRole('button', { name: /submit/i }).click()
    await expect(page.getByText('Some rows have errors')).toBeVisible()

    // Fill in the row
    const row     = page.locator('tbody tr').first()
    const selects = row.locator('select')
    await selects.nth(0).selectOption({ index: 1 })
    await selects.nth(1).selectOption({ index: 1 })
    await selects.nth(2).selectOption({ index: 1 })
    await row.locator('input[type="number"]').fill('2')

    await page.getByRole('button', { name: /submit/i }).click()
    await expect(page.getByText(/submitted successfully/i)).toBeVisible()
})

// ---------------------------------------------------------------------------
// Add / remove rows
// ---------------------------------------------------------------------------

test('clicking Add Row adds a second row', async ({ page }) => {
    await page.getByRole('button', { name: 'Add Row' }).click()
    await expect(page.locator('tbody tr')).toHaveCount(2)
})

test('total hours footer appears with multiple rows', async ({ page }) => {
    await page.getByRole('button', { name: 'Add Row' }).click()
    await expect(page.getByText('Total')).toBeVisible()
})
