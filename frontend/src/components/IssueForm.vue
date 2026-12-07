<script setup>
import { ref, watch } from 'vue'

const props = defineProps(['editingId', 'initialForm', 'error'])
const emit = defineEmits(['save', 'cancel'])

// 獨立的表單草稿，驗證通過後才透過 save 事件交給父元件
const form = ref({
  customer_name: '',
  title: '',
  description: '',
  status: 'pending',
  solution: '',
})

// 子元件自己的欄位驗證錯誤
const formError = ref('')

// 父元件載入案件或重設表單時，將初始值複製到草稿
watch(
  function () {
    return props.initialForm
  },
  function (initialForm) {
    form.value = {
      customer_name: initialForm.customer_name,
      title: initialForm.title,
      description: initialForm.description,
      status: initialForm.status,
      solution: initialForm.solution,
    }

    // 載入或重設表單時，同時清除欄位錯誤
    formError.value = ''
  },
  { immediate: true },
)

function submitForm() {
  formError.value = ''

  const customerName = form.value.customer_name.trim()
  const issueTitle = form.value.title.trim()
  const description = form.value.description.trim()

  if (customerName === '' || issueTitle === '' || description === '') {
    formError.value = '請填寫客戶名稱、問題標題及問題描述，不能只輸入空白。'
    return
  }

  // 驗證通過後，傳出整理過的資料
  emit('save', {
    customer_name: customerName,
    title: issueTitle,
    description: description,
    status: form.value.status,
    solution: form.value.solution,
  })
}
</script>

<template>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 v-if="props.editingId === null" class="h5 mb-0">
        新增案件
        </h2>
        <h2 v-else class="h5 mb-0">
        編輯案件 {{ props.editingId }}
        </h2>

        <button
        type="button"
        class="btn btn-secondary"
        @click="emit('cancel')"
        >
        清空／取消
        </button>
    </div>

    <form @submit.prevent="submitForm" novalidate>
        <p v-if="formError.length > 0" class="text-danger" role="alert">
            {{ formError }}
        </p>
        <p v-else-if="props.error.length > 0" class="text-danger" role="alert">
            {{ props.error }}
        </p>

        <div class="mb-3">
        <label for="customer-name" class="form-label">
            客戶名稱
        </label>
        <input
            id="customer-name"
            v-model="form.customer_name"
            type="text"
            class="form-control"
            required
        />
        </div>

        <div class="mb-3">
        <label for="issue-title" class="form-label">
            問題標題
        </label>
        <input
            id="issue-title"
            v-model="form.title"
            type="text"
            class="form-control"
            required
        />
        </div>

        <div class="mb-3">
        <label for="issue-description" class="form-label">
            問題描述
        </label>
        <textarea
            id="issue-description"
            v-model="form.description"
            rows="3"
            class="form-control"
            required
        ></textarea>
        </div>

        <div class="mb-3">
        <label for="issue-status" class="form-label">
            處理狀態
        </label>
        <select
            id="issue-status"
            v-model="form.status"
            class="form-select"
        >
            <option value="pending">待處理</option>
            <option value="processing">處理中</option>
            <option value="resolved">已結案</option>
        </select>
        </div>

        <div class="mb-3">
        <label for="issue-solution" class="form-label">
            內部處理紀錄
        </label>
        <textarea
            id="issue-solution"
            v-model="form.solution"
            rows="3"
            class="form-control"
        ></textarea>
        </div>

        <button type="submit" class="btn btn-primary">
            <span v-if="props.editingId === null">新增案件</span>
            <span v-else>儲存修改</span>
        </button>
    </form>
</template>