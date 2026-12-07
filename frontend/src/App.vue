<script setup>
import { ref, computed, onMounted } from 'vue'
import IssueForm from './components/IssueForm.vue'
import { getIssues, createIssue, updateIssue, removeIssue } from './api.js'

const title = '客戶問題追蹤系統'

// 傳給子元件的表單初始值，用於載入案件或重設表單
const initialForm = ref({
  customer_name: '',
  title: '',
  description: '',
  status: 'pending',
  solution: '',
})

// 儲存案件失敗時的提示
const formError = ref('')

// 是否正在儲存，避免重複送出
const isSaving = ref(false)

// 是否正在刪除
const isDeleting = ref(false)

// 刪除相關的錯誤訊息
const deleteError = ref('')

// 是否正在讀取清單
const isLoading = ref(true)

// 清單讀取失敗時的提示
const listError = ref('')

// 讀取、儲存或刪除期間，都視為正在處理
const isBusy = computed(function () {
  return isLoading.value || isSaving.value || isDeleting.value
})

// null 表示目前沒有正在編輯的案件
const editingId = ref(null)

// 儲存從 API 取得的案件清單
const issues = ref([])

// 根據案件清單計算總數
const totalIssues = computed(function () {
  return issues.value.length
})

// 將案件狀態代碼轉成中文
function getStatusText(status) {
  if (status === 'pending') {
    return '待處理'
  }

  if (status === 'processing') {
    return '處理中'
  }

  if (status === 'resolved') {
    return '已結案'
  }

  return '未知狀態'
}

// 讀取案件，統一管理載入狀態與錯誤提示
async function loadIssues(failureMessage = '') {
  isLoading.value = true
  listError.value = ''
  deleteError.value = ''

  try {
    issues.value = await getIssues()
  } catch (error) {
    if (failureMessage !== '') {
      listError.value = failureMessage
    } else {
      listError.value = error.message
    }
  } finally {
    isLoading.value = false
  }
}

async function saveIssue(data) {
  if (isBusy.value) {
    return
  }

  formError.value = ''
  isSaving.value = true

  try {
    if (editingId.value === null) {
      await createIssue(data)
    } else {
      await updateIssue(editingId.value, data)
    }

    // 儲存成功後重設表單
    resetForm()

    await loadIssues(
      '案件已儲存，但清單更新失敗，請按重新載入確認。'
    )
  } catch (error) {
    // 儲存失敗時保留表單內容
    formError.value = error.message
  } finally {
    isSaving.value = false
  }
}

async function deleteIssue(id) {
  if (isBusy.value) {
    return
  }

  const confirmed = window.confirm(`確定要刪除案件 ${id} 嗎？`)

  if (confirmed === false) {
    return
  }

  deleteError.value = ''
  isDeleting.value = true

  try {
    await removeIssue(id)

    // 確認刪除成功後，才結束對應案件的編輯
    if (editingId.value === id) {
      resetForm()
    }

    await loadIssues(
      '案件已刪除，但清單更新失敗，請按重新載入確認。'
    )
  } catch (error) {
    deleteError.value = error.message
  } finally {
    isDeleting.value = false
  }
}

// 將表單恢復為預設值，並清除錯誤訊息
function resetForm() {
  initialForm.value = {
    customer_name: '',
    title: '',
    description: '',
    status: 'pending',
    solution: '',
  }

  formError.value = ''
  editingId.value = null
}

// 將原案件內容複製到表單
function startEdit(issue) {
  formError.value = ''
  editingId.value = issue.id

  initialForm.value = {
    customer_name: issue.customer_name,
    title: issue.title,
    description: issue.description,
    status: issue.status,
    solution: issue.solution,
  }
}

// 掛載完成後讀取清單
onMounted(loadIssues)

</script>

<template>
  <main class="container py-4">
    <header class="mb-4">
      <h1 class="h3 text-primary">{{ title }}</h1>
      <p class="text-secondary mb-0">
        集中管理客戶案件與處理進度
      </p>
    </header>

    <section class="card mb-4">
      <div class="card-body">
        <p v-if="isSaving" class="text-secondary" role="status">
          正在儲存案件，請稍候。
        </p>

        <p v-else-if="isDeleting" class="text-secondary" role="status">
          正在刪除案件，請稍候。
        </p>

        <fieldset :disabled="isBusy">
          <IssueForm
            :editing-id="editingId"
            :initial-form="initialForm"
            :error="formError"
            @save="saveIssue"
            @cancel="resetForm"
          />
        </fieldset>
      </div>
    </section>

    <section class="card">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h5 mb-0">案件清單</h2>

          <button
            type="button"
            class="btn btn-outline-secondary btn-sm"
            :disabled="isBusy"
            @click="loadIssues()"
          >
            重新載入
          </button>
        </div>
        <p v-if="deleteError !== ''" class="text-danger" role="alert">
          {{ deleteError }}
        </p>
        <p v-if="!isLoading && listError === ''" class="text-secondary">
          案件總數：{{ totalIssues }} 件
        </p>

        <p v-if="isLoading" class="text-secondary mb-0" role="status">
          案件讀取中，請稍候。
        </p>

        <p v-else-if="listError !== ''" class="text-danger mb-0" role="alert">
          {{ listError }}
        </p>

        <div v-else-if="issues.length > 0" class="table-responsive">
          <table class="table table-striped table-hover mb-0">
            <thead>
              <tr>
                <th scope="col">編號</th>
                <th scope="col">客戶名稱</th>
                <th scope="col">問題標題</th>
                <th scope="col">狀態</th>
                <th scope="col">建立時間</th>
                <th scope="col">操作</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="issue in issues" :key="issue.id">
                <td>{{ issue.id }}</td>
                <td>{{ issue.customer_name }}</td>
                <td>{{ issue.title }}</td>
                <td>{{ getStatusText(issue.status) }}</td>
                <td>{{ issue.created_at }}</td>
                <td>
                  <button
                    type="button"
                    :disabled="isBusy"
                    class="btn btn-outline-primary btn-sm me-2"
                    @click="startEdit(issue)"
                  >
                    編輯
                  </button>
                  <button
                    type="button"
                    :disabled="isBusy"
                    class="btn btn-danger btn-sm"
                    @click="deleteIssue(issue.id)"
                  >
                    刪除
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <p v-else class="text-secondary mb-0">
          目前沒有案件
        </p>
      </div>
    </section>
  </main>
</template>