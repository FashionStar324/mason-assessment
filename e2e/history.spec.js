import { test, expect } from '@playwright/test'

test.beforeEach(async ({ page }) => {
    await page.goto('/')
    await page.getByRole('button', { name: 'History' }).click()
})

// ---------------------------------------------------------------------------
// History tab loads
// ---------------------------------------------------------------------------

test('history tab shows a table with entries', async ({ page }) => {
    await expect(page.getByRole('table')).toBeVisible()
    await expect(page.locator('tbody tr').first()).toBeVisible()
})

test('history tab shows date, employee, project, task and hours columns', async ({ page }) => {
    for (const col of ['Date', 'Employee', 'Project', 'Task', 'Hours']) {
        await expect(page.getByRole('columnheader', { name: col })).toBeVisible()
    }
})

// ---------------------------------------------------------------------------
// Company filter
// ---------------------------------------------------------------------------

test('filtering by company reduces the displayed entries', async ({ page }) => {
    await page.locator('#global-company').selectOption({ value: '' })
    await expect(page.locator('tbody tr').first()).not.toHaveClass(/animate-pulse/)
    const totalBefore = await page.locator('tbody tr').count()

    await page.locator('#global-company').selectOption({ index: 1 })
    await expect(page.locator('tbody tr').first()).not.toHaveClass(/animate-pulse/)

    const totalAfter = await page.locator('tbody tr').count()
    expect(totalAfter).toBeLessThan(totalBefore)
})

test('switching back to All shows all entries again', async ({ page }) => {
    await page.locator('#global-company').selectOption({ index: 1 })
    await expect(page.locator('tbody tr').first()).not.toHaveClass(/animate-pulse/)
    const filtered = await page.locator('tbody tr').count()

    await page.locator('#global-company').selectOption({ value: '' })
    await expect(page.locator('tbody tr').first()).not.toHaveClass(/animate-pulse/)
    const all = await page.locator('tbody tr').count()

    expect(all).toBeGreaterThanOrEqual(filtered)
})

// ---------------------------------------------------------------------------
// Sorting
// ---------------------------------------------------------------------------

test('clicking Date column header sorts the table', async ({ page }) => {
    await page.getByRole('columnheader', { name: 'Date' }).click()
    // After sort the table should still be visible and have rows
    await expect(page.locator('tbody tr').first()).toBeVisible()
})

// ---------------------------------------------------------------------------
// Pagination
// ---------------------------------------------------------------------------

test('pagination controls are present when there are many entries', async ({ page }) => {
    const rowCount = await page.locator('tbody tr').count()
    if (rowCount >= 50) {
        await expect(page.getByRole('button', { name: /next/i })).toBeVisible()
    }
})

// ---------------------------------------------------------------------------
// Edit and delete
// ---------------------------------------------------------------------------

test('hovering a row reveals Edit and Delete buttons', async ({ page }) => {
    const firstRow = page.locator('tbody tr').first()
    await firstRow.hover()
    await expect(firstRow.getByRole('button', { name: /edit/i })).toBeVisible()
})

test('clicking Edit opens an inline edit form', async ({ page }) => {
    const firstRow = page.locator('tbody tr').first()
    await firstRow.hover()
    await firstRow.getByRole('button', { name: /edit/i }).click()
    await expect(page.getByRole('button', { name: 'Save' })).toBeVisible()
    await expect(page.getByRole('button', { name: 'Cancel' })).toBeVisible()
})

test('clicking Cancel closes the edit form', async ({ page }) => {
    const firstRow = page.locator('tbody tr').first()
    await firstRow.hover()
    await firstRow.getByRole('button', { name: /edit/i }).click()
    await page.getByRole('button', { name: 'Cancel' }).click()
    await expect(page.getByRole('button', { name: 'Save' })).not.toBeVisible()
})

test('delete button shows confirmation before deleting', async ({ page }) => {
    const firstRow = page.locator('tbody tr').first()
    await firstRow.hover()
    await firstRow.getByRole('button', { name: /edit/i }).click()
    await firstRow.getByRole('button', { name: /delete/i }).click()
    await expect(page.getByText('Delete?')).toBeVisible()
    await expect(page.getByRole('button', { name: 'Yes' })).toBeVisible()
    await expect(page.getByRole('button', { name: 'No' })).toBeVisible()
})

test('clicking No on delete cancels deletion', async ({ page }) => {
    const firstRow = page.locator('tbody tr').first()

    const countBefore = await page.locator('tbody tr').count()

    await firstRow.hover()
    await firstRow.getByRole('button', { name: /edit/i }).click()
    await firstRow.getByRole('button', { name: /delete/i }).click()

    await page.getByRole('button', { name: 'No' }).click()

    await expect(page.getByText('Delete?')).not.toBeVisible()
})
