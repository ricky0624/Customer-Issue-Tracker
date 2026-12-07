const API_URL = '/api/issues.php'

// 共用的 HTTP 請求處理
async function request(url, options = {}) {
  const response = await fetch(url, options)
  const result = await response.json()

  if (!response.ok || result.success !== true) {
    throw new Error(result.message ?? 'API 請求失敗。')
  }

  return result
}

// 取得案件清單
export async function getIssues() {
  const result = await request(API_URL)

  return result.data
}

// 新增案件
export async function createIssue(data) {
  const result = await request(API_URL, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(data),
  })

  return result.data
}

// 修改指定案件
export async function updateIssue(id, data) {
  const result = await request(`${API_URL}?id=${id}`, {
    method: 'PUT',
    headers: {
      'Content-Type': 'application/json',
    },
    body: JSON.stringify(data),
  })

  return result.data
}

// 刪除指定案件
export async function removeIssue(id) {
  const result = await request(`${API_URL}?id=${id}`, {
    method: 'DELETE',
  })

  return result.data
}