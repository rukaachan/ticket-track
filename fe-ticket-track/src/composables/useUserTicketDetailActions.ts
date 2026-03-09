import { computed, ref, type Ref } from 'vue'
import {
  createReply,
  downloadTicketAttachment,
  fetchTicket,
  submitTicketFeedback,
  uploadTicketAttachment,
} from '@/api/tickets'
import { extractApiErrorMessage } from '@/security/apiError'
import type { TicketAttachmentDto, TicketDto } from '@/types/api'
import {
  allowedAttachmentExtensions,
  maxAttachmentBytes,
} from '@/constants/attachments'

export function useUserTicketDetailActions(code: Ref<string>) {
  const loading = ref(false)
  const sending = ref(false)
  const sendingFeedback = ref(false)
  const error = ref('')
  const reply = ref('')
  const attachmentInput = ref<HTMLInputElement | null>(null)
  const attachmentBusy = ref(false)
  const rating = ref(5)
  const feedbackComment = ref('')
  const ticket = ref<TicketDto | null>(null)

  const isDone = computed(() => ticket.value?.status === 'resolved')
  const hasFeedback = computed(() => Boolean(ticket.value?.feedback))
  const attachments = computed(() => ticket.value?.attachments ?? [])

  async function load() {
    loading.value = true
    error.value = ''

    try {
      const response = await fetchTicket(code.value)
      ticket.value = response.data
    } catch (caughtError: unknown) {
      error.value = extractApiErrorMessage(caughtError)
    } finally {
      loading.value = false
    }
  }

  async function submitReply() {
    if (isDone.value || !reply.value.trim()) {
      return
    }

    sending.value = true

    try {
      await createReply(code.value, { content: reply.value })
      reply.value = ''
      await load()
    } catch (caughtError: unknown) {
      error.value = extractApiErrorMessage(caughtError)
    } finally {
      sending.value = false
    }
  }

  async function submitFeedback() {
    if (!ticket.value || !isDone.value || hasFeedback.value) {
      return
    }

    sendingFeedback.value = true

    try {
      await submitTicketFeedback(code.value, {
        rating: rating.value,
        comment: feedbackComment.value || undefined,
      })
      await load()
    } catch (caughtError: unknown) {
      error.value = extractApiErrorMessage(caughtError)
    } finally {
      sendingFeedback.value = false
    }
  }

  function openAttachmentPicker() {
    attachmentInput.value?.click()
  }

  async function uploadAttachment(event: Event) {
    if (!ticket.value) {
      return
    }

    const input = event.target as HTMLInputElement
    const file = input.files?.[0]
    if (!file) {
      return
    }

    const extension = file.name.split('.').pop()?.toLowerCase() ?? ''
    if (
      !allowedAttachmentExtensions.includes(
        extension as (typeof allowedAttachmentExtensions)[number],
      )
    ) {
      error.value = 'Format file tidak didukung'
      input.value = ''
      return
    }

    if (file.size > maxAttachmentBytes) {
      error.value = 'Ukuran file maksimal 5 MB'
      input.value = ''
      return
    }

    attachmentBusy.value = true
    error.value = ''

    try {
      await uploadTicketAttachment(code.value, file)
      await load()
    } catch (caughtError: unknown) {
      error.value = extractApiErrorMessage(caughtError)
    } finally {
      attachmentBusy.value = false
      input.value = ''
    }
  }

  async function downloadAttachmentFile(attachment: TicketAttachmentDto) {
    try {
      const fileBlob = await downloadTicketAttachment(code.value, attachment.id)
      const fileUrl = URL.createObjectURL(fileBlob)
      const anchor = document.createElement('a')
      anchor.href = fileUrl
      anchor.download = attachment.original_name
      anchor.click()
      URL.revokeObjectURL(fileUrl)
    } catch (caughtError: unknown) {
      error.value = extractApiErrorMessage(caughtError)
    }
  }

  return {
    loading,
    sending,
    sendingFeedback,
    error,
    reply,
    attachmentInput,
    attachmentBusy,
    rating,
    feedbackComment,
    ticket,
    isDone,
    hasFeedback,
    attachments,
    load,
    submitReply,
    submitFeedback,
    openAttachmentPicker,
    uploadAttachment,
    downloadAttachmentFile,
  }
}
