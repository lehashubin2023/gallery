!include "LogicLib.nsh"

; A per-user installation keeps its data path across upgrades and uninstalls.
!macro customInstallMode
  StrCpy $isForceCurrentInstall "1"
!macroend

!ifndef BUILD_UNINSTALLER
  Var GalleryDir
  !define GALLERY_PROFILE "$APPDATA\${PRODUCT_FILENAME}"

  !macro customInit
    StrCpy $GalleryDir "$DOCUMENTS\${PRODUCT_FILENAME}"
  !macroend

  !macro customPageAfterChangeDir
    !define MUI_DIRECTORYPAGE_VARIABLE $GalleryDir
    !define MUI_PAGE_HEADER_TEXT "Gallery location"
    !define MUI_PAGE_HEADER_SUBTEXT "Choose where to store your photos and database."
    !define MUI_DIRECTORYPAGE_TEXT_TOP "Select an empty local folder or an existing LocalGallery folder. If you have a gallery from version 0.1.0, choosing an empty folder will copy it there and keep the original."
    !define MUI_DIRECTORYPAGE_TEXT_DESTINATION "Gallery folder"
    !define MUI_PAGE_CUSTOMFUNCTION_PRE GalleryPre
    !define MUI_PAGE_CUSTOMFUNCTION_LEAVE GalleryLeave
    !insertmacro MUI_PAGE_DIRECTORY
  !macroend

  Function GalleryPre
    IfFileExists "${GALLERY_PROFILE}\settings.json" 0 +2
      Abort
  FunctionEnd

  Function GalleryLeave
    ; NSIS GetFullPathName returns an empty string for a new folder.
    StrCpy $4 $GalleryDir
    System::Call 'kernel32::GetFullPathNameW(w r4, i ${NSIS_MAX_STRLEN}, w .r0, p 0) i.r1'
    StrCpy $2 $0 2
    ${If} $1 == 0
    ${OrIf} $1 >= ${NSIS_MAX_STRLEN}
    ${OrIf} $2 == "\\"
      MessageBox MB_ICONSTOP "Choose a local gallery folder."
      Abort
    ${EndIf}
    StrCpy $GalleryDir $0
    StrLen $0 "$INSTDIR\"
    StrCpy $1 "$GalleryDir\" $0
    ${If} $1 == "$INSTDIR\"
      MessageBox MB_ICONSTOP "Choose a folder outside the program directory."
      Abort
    ${EndIf}

    ClearErrors
    CreateDirectory "$GalleryDir"
    IfErrors writeError
    GetTempFileName $0 "$GalleryDir"
    IfErrors writeError
    Delete "$0"

    IfFileExists "$GalleryDir\database.sqlite" 0 checkEmpty
    IfFileExists "$GalleryDir\images\*.*" done invalid
    checkEmpty:
    FindFirst $0 $1 "$GalleryDir\*.*"
    loop:
      StrCmp $1 "" empty
      StrCmp $1 "." next
      StrCmp $1 ".." next
      FindClose $0
      Goto invalid
    next:
      FindNext $0 $1
      Goto loop
    empty:
      FindClose $0
      Goto done
    invalid:
      MessageBox MB_ICONSTOP "Choose an empty folder or a gallery containing database.sqlite and images."
      Abort
    writeError:
      MessageBox MB_ICONSTOP "Cannot write to this folder. Choose a writable local folder."
      Abort
    done:
  FunctionEnd

  !macro customInstall
    ${IfNot} ${FileExists} "${GALLERY_PROFILE}\settings.json"
      ClearErrors
      CreateDirectory "$GalleryDir"
      CreateDirectory "${GALLERY_PROFILE}"
      FileOpen $0 "${GALLERY_PROFILE}\gallery.path" w
      ; Write the Unicode string as UTF-16LE, including paths outside the system code page.
      StrCpy $4 $GalleryDir
      StrLen $1 $4
      IntOp $1 $1 * 2
      System::Call 'kernel32::WriteFile(p r0, w r4, i r1, *i .r2, p 0) i.r3'
      FileClose $0
      ${If} $3 == 0
      ${OrIf} $2 != $1
        MessageBox MB_ICONSTOP "Could not save your gallery location." /SD IDOK
        Abort
      ${EndIf}
    ${EndIf}
  !macroend
!endif
