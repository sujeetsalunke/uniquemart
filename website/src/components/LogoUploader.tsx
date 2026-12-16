'use client';

import { useRef, useState } from 'react';
import { FileText, Image as ImageIcon, Trash2, UploadCloud } from 'lucide-react';
import { validateLogoFile } from '@/lib/logoValidation';

interface LogoUploaderProps {
  file: File | null;
  onFileChange: (file: File | null) => void;
}

export function LogoUploader({ file, onFileChange }: LogoUploaderProps) {
  const inputRef = useRef<HTMLInputElement>(null);
  const [error, setError] = useState<string | null>(null);
  const [previewUrl, setPreviewUrl] = useState<string | null>(null);

  const handleSelect = (selected: File | null) => {
    setError(null);
    if (previewUrl) {
      URL.revokeObjectURL(previewUrl);
      setPreviewUrl(null);
    }

    if (!selected) {
      onFileChange(null);
      return;
    }

    const check = validateLogoFile(selected);
    if (!check.valid) {
      setError(check.error || 'Invalid file.');
      onFileChange(null);
      if (inputRef.current) inputRef.current.value = '';
      return;
    }

    if (selected.type.startsWith('image/')) {
      setPreviewUrl(URL.createObjectURL(selected));
    }
    onFileChange(selected);
  };

  const handleRemove = () => {
    handleSelect(null);
    if (inputRef.current) inputRef.current.value = '';
  };

  return (
    <div className="space-y-2">
      <label className="block text-xs font-heading font-bold text-[#181A1C]">
        Company Logo / Artwork (Optional — PNG, JPG, WEBP, PDF up to 5 MB)
      </label>

      {!file ? (
        <label className="flex flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-[#AAABAE] bg-[#F3F5F7] hover:border-[#0077B6] hover:bg-[#E6F4FA]/40 px-4 py-6 cursor-pointer transition-colors text-center">
          <UploadCloud className="w-6 h-6 text-[#0077B6]" />
          <span className="text-sm font-heading font-semibold text-[#181A1C]">
            Click to upload your logo for a free 24-hr digital mockup
          </span>
          <span className="text-xs text-[#66686D]">Max 5 MB • PNG, JPG, WEBP, or PDF</span>
          <input
            ref={inputRef}
            type="file"
            accept=".png,.jpg,.jpeg,.webp,.pdf,image/png,image/jpeg,image/webp,application/pdf"
            onChange={(e) => handleSelect(e.target.files?.[0] || null)}
            className="sr-only"
          />
        </label>
      ) : (
        <div className="flex items-center justify-between gap-3 rounded-xl border border-[#E2E4E7] bg-[#F3F5F7] p-3">
          <div className="flex items-center gap-3 min-w-0">
            {previewUrl ? (
              <img src={previewUrl} alt="Logo preview" className="w-12 h-12 rounded-lg object-contain bg-white border border-[#E2E4E7] p-1 shrink-0" />
            ) : (
              <div className="w-12 h-12 rounded-lg bg-white border border-[#E2E4E7] flex items-center justify-center text-[#D32027] shrink-0">
                {file.type === 'application/pdf' ? <FileText className="w-5 h-5" /> : <ImageIcon className="w-5 h-5" />}
              </div>
            )}
            <div className="min-w-0">
              <p className="text-sm font-heading font-semibold text-[#181A1C] truncate">{file.name}</p>
              <p className="text-xs text-[#66686D] tabular-nums">{(file.size / 1024).toFixed(0)} KB</p>
            </div>
          </div>
          <button
            type="button"
            onClick={handleRemove}
            aria-label="Remove uploaded logo"
            className="p-2 rounded-full text-[#D32027] hover:bg-[#FDECEC] transition-colors shrink-0 cursor-pointer"
          >
            <Trash2 className="w-4 h-4" />
          </button>
        </div>
      )}

      {error && (
        <p role="alert" className="text-xs font-semibold text-[#D32027]">
          {error}
        </p>
      )}
    </div>
  );
}
